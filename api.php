<?php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['action']) &&
    $_POST['action'] === 'get_ai_insights') {

    header('Content-Type: application/json');

    if (ob_get_length()) {
        ob_clean();
    }

    if (!isset($_SESSION['user_id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'User session expired. Please log in again.'
        ]);
        exit();
    }

    $user_id = $_SESSION['user_id'];

    function markdownToHtmlMock($text) {
        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $text);
        $text = preg_replace('/\*(.*?)\*/', '<em>$1</em>', $text);
        
        $lines = explode("\n", $text);
        $inList = false;
        $processedLines = [];

        foreach ($lines as $line) {
            if (preg_match('/^\s*[-•]\s+(.*)$/', $line, $matches)) {
                if (!$inList) {
                    $processedLines[] = '<ul style="margin-top: 8px; margin-bottom: 8px;">';
                    $inList = true;
                }
                $processedLines[] = '<li style="margin-bottom: 6px;">' . $matches[1] . '</li>';
            } else {
                if ($inList) {
                    $processedLines[] = '</ul>';
                    $inList = false;
                }
                if (trim($line) !== '') {
                    $processedLines[] = '<p style="margin: 8px 0;">' . $line . '</p>';
                }
            }
        }

        if ($inList) {
            $processedLines[] = '</ul>';
        }

        return implode("\n", $processedLines);
    }

    try {
        // Enhanced query with calculated priority
       $stmt = $conn->prepare("
    SELECT 
        nom_mod, 
        difficulté, 
        progress, 
        understanding_level, 
        career_importance, 
        exam_date,
        DATEDIFF(exam_date, CURDATE()) as days_until_exam,
        CASE 
            WHEN DATEDIFF(exam_date, CURDATE()) <= 7 THEN 'Critical'
            WHEN DATEDIFF(exam_date, CURDATE()) <= 14 THEN 'Urgent'
            WHEN DATEDIFF(exam_date, CURDATE()) <= 30 THEN 'Normal'
            ELSE 'Long term'
        END as urgency_level,
        (100 - progress) as remaining_progress,
        (CASE 
            WHEN difficulté >= 4 AND progress < 50 THEN 100
            WHEN difficulté >= 3 AND progress < 60 THEN 80
            WHEN career_importance >= 4 AND progress < 70 THEN 90
            ELSE 50
        END) as priority_score
    FROM modules
    WHERE id_user = ?
    ORDER BY priority_score DESC, days_until_exam ASC
");

        $stmt->execute([$user_id]);
        $user_modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($user_modules)) {
            echo json_encode([
                'success' => true,
                'insights' => '<div style="padding: 20px; text-align: center;">
                    <strong>📚 No modules found!</strong><br>
                    Please add some courses first to get personalized AI insights.
                </div>'
            ]);
            exit();
        }

        // Calculate advanced metrics
        $total_progress = 0;
        $critical_count = 0;
        $urgent_count = 0;
        $high_risk_modules = [];
        $recommended_focus = [];
        
        foreach ($user_modules as $mod) {
            $total_progress += $mod['progress'];
            
            if ($mod['days_until_exam'] <= 7 && $mod['progress'] < 60) {
                $critical_count++;
                $high_risk_modules[] = $mod['nom_mod'];
            } elseif ($mod['days_until_exam'] <= 14 && $mod['progress'] < 50) {
                $urgent_count++;
            }
            
            if ($mod['priority_score'] >= 80) {
                $recommended_focus[] = $mod['nom_mod'];
            }
        }
        
        $avg_progress = round($total_progress / count($user_modules));
        
        // Build intelligent context
        $context = "You are an expert academic advisor with deep expertise in learning optimization. 
        Analyze this student's data and provide strategic, personalized advice.\n\n";
        
        $context .= "=== STUDENT MODULES ===\n";
        foreach ($user_modules as $mod) {
            $context .= sprintf(
                "• %s\n  - Difficulty: %d/5 | Progress: %d%% | Understanding: %d/5\n  - Career Importance: %d/5 | Exam: %s (%d days left)\n  - Priority Score: %d/100\n\n",
                $mod['nom_mod'],
                $mod['difficulté'],
                $mod['progress'],
                $mod['understanding_level'],
                $mod['career_importance'],
                date('M d, Y', strtotime($mod['exam_date'])),
                $mod['days_until_exam'],
                $mod['priority_score']
            );
        }
        
        $context .= "=== KEY METRICS ===\n";
        $context .= "• Average Progress: {$avg_progress}%\n";
        $context .= "• Critical Modules (exam in <7 days, progress <60%): {$critical_count}\n";
        $context .= "• High Priority Modules: " . (count($recommended_focus) > 0 ? implode(', ', $recommended_focus) : 'None') . "\n\n";
        
        $context .= "=== INSTRUCTION ===\n";
        $context .= "Provide EXACTLY 3 actionable insights in this format:\n\n";
        $context .= "**1. 🎯 Priority Focus**\n";
        $context .= "- Identify the MOST critical module needing immediate attention\n";
        $context .= "- Explain WHY based on exam date, current progress, and difficulty\n";
        $context .= "- Give ONE specific action for the next 24 hours\n\n";
        
        $context .= "**2. 📊 Study Strategy Optimization**\n";
        $context .= "- Recommend a specific learning technique for their weakest area\n";
        $context .= "- Include time allocation suggestions (e.g., 'Spend 2 hours on X, then 1 hour on Y')\n";
        $context .= "- Address their current progress gap\n\n";
        
        $context .= "**3. 💡 Career & Motivation Connection**\n";
        $context .= "- Connect 1-2 modules to real-world career outcomes\n";
        $context .= "- Provide encouragement based on their achievements\n";
        $context .= "- Suggest a quick win to build momentum\n\n";
        
        $context .= "Keep each bullet point focused and actionable. Use clear, encouraging language. 
        Be specific about module names and numbers (percentages, days).";

        // GROQ API Configuration
        $apiKey = 'YOUR_GROQ_API_KEY_HERE'; // REPLACE WITH YOUR ACTUAL API KEY
        $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';
        
        $requestBody = [
            'model' => 'mixtral-8x7b-32768',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are a PhD-level academic advisor. Provide practical, data-driven study advice. 
                    Always mention specific module names, numbers, and timelines. Be encouraging but realistic.'
                ],
                [
                    'role' => 'user',
                    'content' => $context
                ]
            ],
            'temperature' => 0.6, // Lower for more focused advice
            'max_tokens' => 800
        ];
        
        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey
            ],
            CURLOPT_POSTFIELDS => json_encode($requestBody)
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            throw new Exception('CURL Error: ' . curl_error($ch));
        }
        
        curl_close($ch);
        
        if ($httpCode === 200) {
            $responseData = json_decode($response, true);
            $aiText = $responseData['choices'][0]['message']['content'] ?? '';
            
            // Add a professional header to the AI response
            $aiText = "🎓 **AI Study Advisor Insights**\n\n" . $aiText;
            
            echo json_encode([
                'success' => true,
                'insights' => markdownToHtmlMock($aiText)
            ]);
        } else {
    // Enhanced fallback with real data
    // Calculate metrics for fallback
    $total_progress = 0;
    $critical_count = 0;
    $high_risk_modules = [];
    
    foreach ($user_modules as $mod) {
        $total_progress += $mod['progress'];
        if (isset($mod['days_until_exam']) && $mod['days_until_exam'] <= 7 && $mod['progress'] < 60) {
            $critical_count++;
            $high_risk_modules[] = $mod['nom_mod'];
        }
    }
    $avg_progress = round($total_progress / count($user_modules));
    
    $fallbackText = generateLocalInsights($user_modules, $avg_progress, $critical_count, $high_risk_modules);
    echo json_encode([
        'success' => true,
        'insights' => markdownToHtmlMock($fallbackText)
    ]);
}
        
    } catch (Exception $e) {
        // Return a graceful error with helpful fallback
        $errorFallback = generateEmergencyFallback($user_modules ?? []);
        echo json_encode([
            'success' => true, // Still return success to not break the UI
            'insights' => markdownToHtmlMock($errorFallback)
        ]);
    }
    exit();
}

function generateLocalInsights($modules, $avg_progress, $critical_count, $high_risk_modules) {
    $insights = [];
    
    // Calculate days until exam for each module (since it might not be in the array)
    foreach ($modules as &$mod) {
        if (!isset($mod['days_until_exam']) && isset($mod['exam_date'])) {
            $mod['days_until_exam'] = max(0, (strtotime($mod['exam_date']) - time()) / 86400);
            $mod['days_until_exam'] = round($mod['days_until_exam']);
        }
    }
    
    // Priority focus insight - find urgent modules
    $urgent_modules = [];
    foreach ($modules as $mod) {
        $days_until = isset($mod['days_until_exam']) ? $mod['days_until_exam'] : 999;
        if ($days_until <= 14 && $mod['progress'] < 60) {
            $urgent_modules[] = $mod;
        }
    }
    
    if (!empty($urgent_modules)) {
        $priority = $urgent_modules[0];
        $days_left = isset($priority['days_until_exam']) ? $priority['days_until_exam'] : 'few';
        $insights[] = "**1. 🎯 Priority Focus**\n- **{$priority['nom_mod']}** needs immediate attention! Exam in {$days_left} days but only {$priority['progress']}% complete.\n- **Action:** Spend 2 hours today reviewing key concepts and taking practice quizzes on {$priority['nom_mod']}.\n- **Why:** This has the highest urgency-to-progress gap and could significantly impact your overall performance.";
    } else {
        $hardest = array_reduce($modules, function($carry, $item) {
            if (!$carry || $item['difficulté'] > $carry['difficulté']) return $item;
            return $carry;
        });
        $insights[] = "**1. 🎯 Priority Focus**\n- Focus on **{$hardest['nom_mod']}** (Difficulty: {$hardest['difficulté']}/5) despite good timeline.\n- **Action:** Break down {$hardest['nom_mod']} into 3 subtopics and master one per day this week.\n- **Why:** Mastering difficult modules early gives you a competitive advantage and reduces exam stress.";
    }
    
    // Study strategy insight
    $weak_module = null;
    foreach ($modules as $mod) {
        $expected_understanding = round($mod['progress'] / 20);
        if ($mod['understanding_level'] < $expected_understanding - 1) {
            $weak_module = $mod;
            break;
        }
    }
    
    if ($weak_module) {
        $insights[] = "**2. 📊 Study Strategy Optimization**\n- **Technique:** Use the Feynman Method for {$weak_module['nom_mod']} - teach concepts to an imaginary class.\n- **Schedule:** Study {$weak_module['nom_mod']} for 45 minutes in the morning (when focus peaks), followed by 15 minutes of self-testing.\n- **Gap closure:** Your understanding ({$weak_module['understanding_level']}/5) lags behind progress ({$weak_module['progress']}%) - focus on conceptual clarity before moving forward.";
    } else {
        $first_module = reset($modules);
        $insights[] = "**2. 📊 Study Strategy Optimization**\n- **Technique:** Implement spaced repetition with 24h, 7d, and 30d review cycles.\n- **Schedule:** Allocate 60% of study time to modules below 70% progress, 40% to maintaining others.\n- **Gap closure:** Target increasing your average progress from {$avg_progress}% to 75% within 2 weeks through daily micro-sessions.";
    }
    
    // Career connection insight
    $career_modules = array_filter($modules, function($mod) {
        return $mod['career_importance'] >= 4;
    });
    
    if (!empty($career_modules)) {
        $top_career = reset($career_modules);
        $insights[] = "**3. 💡 Career & Motivation Connection**\n- **Real-world impact:** Mastering {$top_career['nom_mod']} is crucial for your career path (importance {$top_career['career_importance']}/5).\n- **Quick win:** You're at {$top_career['progress']}% - reaching 70% will make you proficient for entry-level tasks.\n- **Motivation:** Your current average of {$avg_progress}% is solid! Just 5-10 hours of focused effort could push you into the top performance tier.";
    } else {
        $best_module = reset($modules);
        $insights[] = "**3. 💡 Career & Motivation Connection**\n- **Real-world impact:** {$best_module['nom_mod']} skills are highly transferable to real projects and interviews.\n- **Quick win:** Complete one practice problem or small project in {$best_module['nom_mod']} today.\n- **Motivation:** Students who maintain consistent study habits like you see 40% better knowledge retention. Keep going! 🚀";
    }
    
    return "🎓 **Your Personalized Study Action Plan**\n\n" . implode("\n\n", $insights) . 
           "\n\n---\n*💡 Tip: Add more modules or update your progress for even better insights!*";
}

function generateEmergencyFallback($modules) {
    if (empty($modules)) {
        return "🎓 **Welcome to AI Study Advisor!**\n\n**1. 🎯 Get Started**\n- Add your first module to receive personalized insights\n- Include difficulty level, exam date, and your current progress\n\n**2. 📊 Maximize Benefits**\n- Update your progress weekly for accurate recommendations\n- Add career importance to get career-focused advice\n\n**3. 💡 Pro Tip**\n- The more data you provide, the smarter your AI insights become!";
    }
    
    return "🎓 **Study Strategy Summary**\n\n**1. 🎯 Immediate Action**\n- Focus on completing your pending modules systematically\n- Review your exam dates and prioritize accordingly\n\n**2. 📊 Study Approach**\n- Study in 45-minute focused sessions with 10-minute breaks\n- Use active recall and practice testing\n\n**3. 💡 Stay Consistent**\n- Small daily progress beats cramming sessions\n- Keep updating your progress for better AI recommendations!";
}
?>