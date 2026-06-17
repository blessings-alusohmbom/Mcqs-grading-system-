<?php
// Automated MCQ Grading and Assessment System

$correct_file = 'correct_answers.json';

function get_correct_answers() {
    global $correct_file;
    if (file_exists($correct_file)) {
        $data = json_decode(file_get_contents($correct_file), true);
        return $data['answers'] ?? [];
    }
    return [];
}

function save_correct_answers($answers) {
    global $correct_file;
    $data = ['answers' => $answers, 'timestamp' => date('Y-m-d H:i:s')];
    file_put_contents($correct_file, json_encode($data, JSON_PRETTY_PRINT));
}

// Handle AJAX POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_correct') {
        $answers = json_decode($_POST['answers'] ?? '[]', true);
        $answers = array_map('strtoupper', array_filter($answers, fn($a) => in_array(strtoupper($a), ['A','B','C','D'])));
        save_correct_answers($answers);
        echo json_encode(['status' => 'success', 'message' => 'Correct answers saved successfully!']);
        exit;
    }

    if ($action === 'grade') {
        $student_name = trim($_POST['student_name'] ?? 'Student');
        $student_answers = json_decode($_POST['answers'] ?? '[]', true);
        
        $correct = get_correct_answers();
        $num_questions = count($correct);
        
        if ($num_questions === 0) {
            echo json_encode(['error' => 'Teacher has not set the correct answers yet.']);
            exit;
        }
        
        $correct_count = 0;
        $wrong_questions = [];
        $detailed = [];
        
        for ($i = 0; $i < $num_questions; $i++) {
            $q_num = $i + 1;
            $stud_ans = strtoupper(trim($student_answers[$i] ?? ''));
            $corr_ans = $correct[$i] ?? '';
            
            $is_correct = ($stud_ans === $corr_ans && $corr_ans !== '');
            if ($is_correct) $correct_count++;
            else if ($corr_ans !== '') $wrong_questions[] = $q_num;
            
            $detailed[] = [
                'question' => $q_num,
                'your_answer' => $stud_ans ?: 'Not answered',
                'correct_answer' => $corr_ans ?: '-',
                'status' => $is_correct ? 'Correct' : 'Wrong'
            ];
        }
        
        $score = $num_questions > 0 ? round(($correct_count / $num_questions) * 100, 2) : 0;
        
        echo json_encode([
            'status' => 'success',
            'student_name' => htmlspecialchars($student_name),
            'score' => $score,
            'correct_count' => $correct_count,
            'total' => $num_questions,
            'wrong_questions' => $wrong_questions,
            'detailed' => $detailed
        ]);
        exit;
    }
}

$current_correct = get_correct_answers();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MCQ Auto Grader</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1100px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        header {
            background: #4a6bdf;
            color: white;
            padding: 30px;
            text-align: center;
        }
        .tabs {
            display: flex;
            background: #f1f1f1;
        }
        .tab {
            flex: 1;
            padding: 18px;
            text-align: center;
            cursor: pointer;
            font-weight: bold;
            transition: 0.3s;
        }
        .tab.active {
            background: white;
            color: #4a6bdf;
            border-bottom: 5px solid #4a6bdf;
        }
        .content { padding: 30px; display: none; }
        .content.active { display: block; }

        input, button {
            padding: 12px;
            margin: 8px 0;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        button {
            background: #4a6bdf;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover { background: #3b5ac2; }

        .questions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(85px, 1fr));
            gap: 12px;
            margin: 20px 0;
        }
        .upload-area {
            border: 4px dashed #4a6bdf;
            padding: 50px;
            text-align: center;
            border-radius: 12px;
            cursor: pointer;
            transition: 0.3s;
        }
        .upload-area:hover { background: #f8f9ff; }

        .result {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            margin: 25px 0;
        }
        .score-circle {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.8em;
            font-weight: bold;
            margin: 20px auto;
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 14px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }
        th { background: #4a6bdf; color: white; }
        .correct { background: #d4edda; }
        .wrong { background: #f8d7da; }
        .message {
            padding: 12px;
            margin: 15px 0;
            border-radius: 8px;
            font-weight: bold;
        }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🚀 Automated MCQ Grading System</h1>
            <p>Fast • Accurate • Instant Feedback</p>
        </header>

        <div class="tabs">
            <div class="tab active" onclick="switchTab(0)">👨‍🏫 Teacher Portal</div>
            <div class="tab" onclick="switchTab(1)">👩‍🎓 Student Portal</div>
        </div>

        <!-- Teacher Portal -->
        <div id="teacher" class="content active">
            <h2>Set Correct Answers</h2>
            <label>Number of Questions: </label>
            <input type="number" id="num_questions" value="10" min="1" max="100" style="width:130px;">
            <button onclick="generateQuestionInputs()">Generate</button>

            <div id="questions_container" class="questions-grid"></div>

            <button onclick="saveCorrectAnswers()" style="padding:15px 40px; font-size:1.1em;">💾 Save Correct Answers</button>

            <div id="teacher_message" class="message" style="display:none;"></div>

            <?php if (!empty($current_correct)): ?>
            <p><strong>Currently Saved (<?=count($current_correct)?> questions):</strong> <?= implode(' • ', $current_correct) ?></p>
            <?php endif; ?>
        </div>

        <!-- Student Portal -->
        <div id="student" class="content">
            <h2>Submit Your MCQ Answers</h2>
            
            <label>Student Name:</label><br>
            <input type="text" id="student_name" value="Student" style="width:350px;">

            <div style="margin:25px 0;">
                <div class="upload-area" id="drop_zone">
                    <p>📄 Drop your answer sheet (TXT/CSV) here</p>
                    <p>or click to browse</p>
                    <input type="file" id="answer_file" accept=".txt,.csv" style="display:none;">
                </div>
            </div>

            <button onclick="gradeAnswers()" style="width:100%; padding:18px; font-size:1.3em;">📊 Grade My Answers</button>

            <div id="student_message" class="message" style="display:none;"></div>

            <!-- Results -->
            <div id="results" class="result" style="display:none;">
                <h2 id="result_title" style="text-align:center;"></h2>
                <div class="score-circle" id="score_display"></div>
                
                <table id="detailed_table">
                    <thead>
                        <tr>
                            <th>Question</th>
                            <th>Your Answer</th>
                            <th>Correct</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
                
                <button onclick="location.reload()" style="width:100%; margin-top:20px;">Submit Another Test</button>
            </div>
        </div>
    </div>

    <script>
        let studentAnswers = [];

        function switchTab(n) {
            document.querySelectorAll('.tab').forEach((t,i)=> t.classList.toggle('active', i===n));
            document.querySelectorAll('.content').forEach((c,i)=> c.classList.toggle('active', i===n));
        }

        function generateQuestionInputs() {
            const num = parseInt(document.getElementById('num_questions').value) || 10;
            const container = document.getElementById('questions_container');
            container.innerHTML = '';

            for (let i = 0; i < num; i++) {
                const div = document.createElement('div');
                div.innerHTML = `
                    <label>Q${i+1}</label>
                    <input type="text" maxlength="1" class="q-input" data-index="${i}"
                           style="text-align:center;font-size:1.2em;font-weight:bold;"
                           oninput="this.value=this.value.toUpperCase().replace(/[^ABCD]/g,'')">
                `;
                container.appendChild(div);
            }
        }

        function saveCorrectAnswers() {
            const inputs = document.querySelectorAll('#questions_container input');
            const answers = Array.from(inputs).map(inp => inp.value.trim());
            
            if (answers.some(a => !['A','B','C','D'].includes(a))) {
                showMessage('teacher_message', 'All answers must be A, B, C or D!', 'error');
                return;
            }

            fetch('', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=save_correct&answers=${JSON.stringify(answers)}`
            })
            .then(r => r.json())
            .then(data => {
                showMessage('teacher_message', data.message, 'success');
                setTimeout(() => location.reload(), 1200);
            });
        }

        function showMessage(id, text, type) {
            const el = document.getElementById(id);
            el.textContent = text;
            el.className = `message ${type}`;
            el.style.display = 'block';
        }

        // File Upload Handling
        const dropZone = document.getElementById('drop_zone');
        const fileInput = document.getElementById('answer_file');

        dropZone.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', handleFileSelect);

        dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.style.borderColor = '#28a745'; });
        dropZone.addEventListener