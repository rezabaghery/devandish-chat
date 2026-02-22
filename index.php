<?php
error_reporting(0);
ini_set('display_errors', 0);
@date_default_timezone_set('Asia/Tehran');
@ini_set('upload_max_filesize', '10M');
@ini_set('post_max_size', '10M');

if (ob_get_level() == 0) ob_start();

$storage_dir = __DIR__ . '/chat_storage';
$uploads_dir = $storage_dir . '/uploads';
$db_file = $storage_dir . '/data.json';

if (!is_dir($storage_dir)) { @mkdir($storage_dir, 0777, true); @chmod($storage_dir, 0777); }
if (!is_dir($uploads_dir)) { @mkdir($uploads_dir, 0777, true); @chmod($uploads_dir, 0777); }
if (!file_exists($db_file)) { @file_put_contents($db_file, json_encode([])); @chmod($db_file, 0777); }

function clean_output() { while (ob_get_level() > 0) ob_end_clean(); }

if (!isset($_COOKIE['anon_id'])) {
    $user_id = 'u' . rand(1000, 9999);
    setcookie('anon_id', $user_id, time() + (86400 * 365), "/");
    $_COOKIE['anon_id'] = $user_id;
} else {
    $user_id = $_COOKIE['anon_id'];
}

// --- Reaction Handler ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reaction'])) {
    clean_output();
    $msg_id = $_POST['msg_id'] ?? '';
    $reaction = $_POST['reaction'] ?? '';
    $allowed_reactions = ['👍', '👎', '❤️', '💔', '🔥'];

    if (!empty($msg_id) && in_array($reaction, $allowed_reactions)) {
        $fp = fopen($db_file, 'c+');
        if (flock($fp, LOCK_EX)) {
            $content = stream_get_contents($fp);
            $messages = json_decode($content, true) ?: [];

            foreach ($messages as &$msg) {
                if ($msg['id'] === $msg_id) {
                    if (!isset($msg['reactions'])) $msg['reactions'] = [];
                    if (!isset($msg['reactions'][$reaction])) $msg['reactions'][$reaction] = [];

                    $idx = array_search($user_id, $msg['reactions'][$reaction]);
                    if ($idx !== false) {
                        array_splice($msg['reactions'][$reaction], $idx, 1);
                        if (empty($msg['reactions'][$reaction])) unset($msg['reactions'][$reaction]);
                    } else {
                        $msg['reactions'][$reaction][] = $user_id;
                    }
                    break;
                }
            }

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($messages, JSON_UNESCAPED_UNICODE));
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }
    die("OK");
}

// --- POST Handler ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['reaction'])) {
    clean_output();

    $msg_text = "";
    if (isset($_POST['msg_base64'])) {
        $msg_text = trim(base64_decode($_POST['msg_base64']));
        $msg_text = urldecode($msg_text);
    }

    $reply_info = null;
    if (isset($_POST['reply_data']) && !empty($_POST['reply_data'])) {
        $reply_info = json_decode($_POST['reply_data'], true);
    }

    $file_info = null;
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $f = $_FILES['file'];
        if ($f['size'] > 16 * 1024 * 1024) { die("ERR_SIZE"); }

        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp3', 'ogg', 'wav', 'm4a', 'pdf', 'txt', 'zip', 'rar'];
        //if (!in_array($ext, $allowed)) { die("ERR_TYPE"); }

        $new_name = uniqid('f_') . '.' . $ext;
        $dest = $uploads_dir . '/' . $new_name;

        if (move_uploaded_file($f['tmp_name'], $dest)) {
            $file_info = [
                'name' => htmlspecialchars(basename($f['name'])),
                'path' => 'chat_storage/uploads/' . $new_name,
                'type' => $ext,
                'size' => round($f['size'] / 1024, 1) . ' KB'
            ];
        } else { die("ERR_UPLOAD"); }
    }

    if (!empty($msg_text) || $file_info) {
        if (!is_writable($db_file)) @chmod($db_file, 0777);

        $fp = fopen($db_file, 'c+');
        if (flock($fp, LOCK_EX)) {
            $content = stream_get_contents($fp);
            $messages = json_decode($content, true) ?: [];

            $messages[] = [
                'id' => uniqid(),
                'user' => $user_id,
                'text' => htmlspecialchars($msg_text),
                'time' => date("H:i"),
                'reply' => $reply_info,
                'file' => $file_info,
                'reactions' => []
            ];

            if (count($messages) > 5000) {
                $old_msgs = array_slice($messages, 0, count($messages) - 5000);
                $messages = array_slice($messages, -5000);
                foreach ($old_msgs as $m) {
                    if (isset($m['file']['path']) && file_exists(__DIR__ . '/' . $m['file']['path'])) {
                        @unlink(__DIR__ . '/' . $m['file']['path']);
                    }
                }
            }

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($messages, JSON_UNESCAPED_UNICODE));
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }

    die("SAVED");
}

// --- GET Handler ---
if (isset($_GET['fetch'])) {
    clean_output();
    header('Content-Type: application/json; charset=utf-8');
    header("Cache-Control: no-store, no-cache, must-revalidate");
    $content = @file_get_contents($db_file);
    die(($content === false || empty($content)) ? "[]" : $content);
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>devandish</title>
    <style>
        :root {
            --bg-deep: #0a0a0f;
            --bg-card: rgba(255, 255, 255, 0.03);
            --neon-pink: #ff2d75;
            --neon-cyan: #00e5ff;
            --neon-purple: #b14eff;
            --neon-blue: #4d7cff;
            --glass-border: rgba(255, 255, 255, 0.08);
            --text-main: #f0f0f5;
            --text-muted: rgba(255,255,255,0.5);
            --msg-me: linear-gradient(135deg, rgba(77, 124, 255, 0.25), rgba(177, 78, 255, 0.2));
            --msg-other: rgba(255, 255, 255, 0.05);
            --shadow-glow: 0 0 40px rgba(0, 229, 255, 0.1);
        }

        * {
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
            -webkit-font-smoothing: antialiased;
        }

        html, body {
            margin: 0; padding: 0; height: 100%; width: 100%;
            background: var(--bg-deep); color: var(--text-main);
            font-family: 'Vazirmatn', system-ui, sans-serif;
            overflow: hidden;
        }

        body {
            display: flex; justify-content: center; align-items: center;
            background:
                    radial-gradient(circle at 10% 20%, rgba(177, 78, 255, 0.1) 0%, transparent 40%),
                    radial-gradient(circle at 90% 80%, rgba(0, 229, 255, 0.1) 0%, transparent 40%),
                    var(--bg-deep);
            background-attachment: fixed;
        }

        /* Particles */
        .particles { position: fixed; inset: 0; pointer-events: none; z-index: 0; overflow: hidden; }
        .particle { position: absolute; border-radius: 50%; opacity: 0.3; animation: float linear infinite; }
        @keyframes float {
            0% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            20% { opacity: 0.5; }
            80% { opacity: 0.5; }
            100% { transform: translateY(-100px) rotate(360deg); opacity: 0; }
        }

        .app {
            position: relative; z-index: 10;
            display: flex; flex-direction: column;
            width: 100%; height: 100dvh;
            background: var(--bg-card);
            backdrop-filter: blur(30px); -webkit-backdrop-filter: blur(30px);
        }

        @media (min-width: 768px) {
            .app {
                max-width: 850px; height: 92vh;
                border-radius: 28px;
                border: 1px solid var(--glass-border);
                box-shadow: 0 20px 60px -10px rgba(0,0,0,0.6);
            }
        }

        header {
            padding: 14px 20px;
            background: rgba(0,0,0,0.2);
            border-bottom: 1px solid var(--glass-border);
            display: flex; justify-content: space-between; align-items: center;
            flex-shrink: 0;
        }

        .brand {
            display: flex; align-items: center; gap: 10px;
            font-weight: 800; font-size: 1.2rem; letter-spacing: 0.5px;
            background: linear-gradient(135deg, #fff, #aaa);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .brand i { color: var(--neon-cyan); -webkit-text-fill-color: initial; }

        .uid-badge {
            font-size: 0.75rem; font-family: monospace;
            color: var(--text-muted);
            background: rgba(255,255,255,0.05);
            padding: 4px 10px; border-radius: 8px;
            border: 1px solid var(--glass-border);
        }

        /* Chat Area */
        #chat-area {
            flex: 1; overflow-y: auto; padding: 20px;
            display: flex; flex-direction: column; gap: 10px;
            scroll-behavior: smooth;
            overscroll-behavior-y: contain;
        }
        #chat-area::-webkit-scrollbar { width: 4px; }
        #chat-area::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 10px; }

        .empty-state {
            flex: 1; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            color: var(--text-muted); opacity: 0.5;
        }

        /* Messages */
        .msg-wrapper {
            display: flex; flex-direction: column; max-width: 85%;
            position: relative;
            animation: popIn 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        @keyframes popIn { from { opacity: 0; transform: scale(0.95) translateY(10px); } to { opacity: 1; transform: scale(1) translateY(0); } }

        .msg-wrapper.me { align-self: flex-end; align-items: flex-end; }
        .msg-wrapper:not(.me) { align-self: flex-start; align-items: flex-start; }

        .msg {
            padding: 10px 14px; border-radius: 18px;
            font-size: 0.95rem; line-height: 1.5;
            position: relative; word-break: break-word;
            cursor: pointer; user-select: none;
            transition: background 0.2s;
        }

        .msg-wrapper.me .msg {
            background: var(--msg-me);
            border: 1px solid rgba(255,255,255,0.05);
            border-bottom-left-radius: 4px;
            color: #fff;
        }
        .msg-wrapper:not(.me) .msg {
            background: var(--msg-other);
            border: 1px solid var(--glass-border);
            border-bottom-right-radius: 4px;
            color: #e0e0e0;
        }
        .msg:active { filter: brightness(1.2); }

        .msg-meta {
            display: flex; justify-content: space-between; align-items: center; gap: 12px;
            font-size: 0.7rem; margin-bottom: 4px; opacity: 0.6;
        }
        .msg-actions {
            display: flex; align-items: center; gap: 8px; margin-top: 4px;
        }

        /* Reply Button (Inside Message) */
        .btn-reply-msg {
            background: none; border: none; color: var(--text-muted);
            font-size: 0.8rem; padding: 4px; cursor: pointer;
            opacity: 0.6; transition: 0.2s;
            display: flex; align-items: center; justify-content: center;
        }
        .btn-reply-msg:hover { color: var(--neon-cyan); opacity: 1; transform: scale(1.1); }
        .reply-bubble {
            background: rgba(0,0,0,0.2);
            border-right: 2px solid var(--neon-cyan);
            padding: 6px 10px; margin-bottom: 6px;
            border-radius: 6px; font-size: 0.75rem;
            display: flex; flex-direction: column;
        }
        .r-user { color: var(--neon-cyan); font-weight: bold; font-size: 0.7rem; }
        .r-text { opacity: 0.8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 200px; }

        /* File Styles */
        .file-box {
            display: flex; align-items: center; gap: 10px;
            background: rgba(0,0,0,0.2); padding: 8px 12px;
            border-radius: 10px; margin-top: 6px; text-decoration: none; color: inherit;
            border: 1px solid rgba(255,255,255,0.05);
        }
        .file-icon { font-size: 1.4rem; color: var(--neon-pink); }
        .file-name { font-size: 0.85rem; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 180px; }
        .img-thumb { max-width: 100%; border-radius: 10px; margin-top: 6px; display: block; }

        /* Reactions */
        .reactions-row {
            display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px;
        }
        .reaction-chip {
            font-size: 0.8rem; padding: 2px 8px; border-radius: 12px;
            background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.05);
            cursor: pointer; display: flex; align-items: center; gap: 4px;
        }
        .reaction-chip.active { background: rgba(0, 229, 255, 0.15); border-color: rgba(0, 229, 255, 0.3); }

        /* Picker */
        .reaction-picker {
            position: fixed; /* Fixed is safer for mobile overflow */
            background: rgba(20, 20, 30, 0.95); backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border); border-radius: 50px;
            padding: 8px 16px; display: flex; gap: 8px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            z-index: 1000; opacity: 0; pointer-events: none;
            transform: scale(0.8); transition: 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .reaction-picker.show { opacity: 1; pointer-events: auto; transform: scale(1); }
        .reaction-picker button {
            background: none; border: none; font-size: 1.5rem; cursor: pointer;
            transition: transform 0.2s; padding: 0;
        }
        .reaction-picker button:hover { transform: scale(1.3); }

        /* Input Area */
        .input-area {
            padding: 12px 16px;
            background: rgba(10, 10, 15, 0.8);
            border-top: 1px solid var(--glass-border);
            flex-shrink: 0;
            padding-bottom: max(12px, env(safe-area-inset-bottom));
        }

        .preview-bar {
            display: none; align-items: center; justify-content: space-between;
            padding: 8px 12px; margin-bottom: 8px; border-radius: 10px;
            font-size: 0.8rem; background: rgba(0, 229, 255, 0.1); border-left: 3px solid var(--neon-cyan);
        }
        .preview-bar.file { background: rgba(255, 45, 117, 0.1); border-color: var(--neon-pink); }

        .input-row { display: flex; gap: 10px; align-items: center; }

        .input-wrapper {
            flex: 1; display: flex; align-items: center;
            background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border);
            border-radius: 24px; padding: 0 4px 0 12px;
            transition: 0.3s;
        }
        .input-wrapper:focus-within { border-color: var(--neon-cyan); background: rgba(255,255,255,0.08); }

        input[type="text"] {
            flex: 1; padding: 12px 0; background: none; border: none; outline: none;
            color: #fff; font-size: 1rem;
        }

        .btn-attach {
            padding: 0px; color: var(--text-muted); cursor: pointer;
            transition: color 0.2s; background: none; border: none;
        }
        .btn-attach:hover { color: var(--neon-pink); }

        .btn-send {
            width: 48px; height: 48px;
            background: linear-gradient(135deg, var(--neon-cyan), var(--neon-blue));
            border-radius: 50%; border: none; color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; cursor: pointer;
            box-shadow: 0 4px 15px rgba(0, 229, 255, 0.3);
            flex-shrink: 0; /* Fix for Android stretching */
            transition: transform 0.2s;
            padding-right: 7px;
        }

        .btn-send:active { transform: scale(0.9); }
        .btn-send svg {
            transform: rotate(180deg);
            stroke: rgb(255, 255, 255);
            fill: none;
            stroke-width: 2;
        }
        #overlay { position: fixed; inset: 0; z-index: 999; display: none; }
        #overlay.show { display: block; }

        #toast {
            position: fixed; top: 60px; left: 50%; transform: translateX(-50%);
            padding: 8px 16px; border-radius: 20px;
            background: rgba(30,30,40,0.9); border: 1px solid var(--glass-border);
            font-size: 0.8rem; opacity: 0; pointer-events: none; transition: 0.3s; z-index: 2000;
        }

        .btn-reply-msg {
            color: var(--text-muted);
        }
    </style>
</head>
<body>

<div class="particles" id="particles"></div>
<div id="overlay" onclick="closePicker()"></div>
<div id="toast"></div>

<div class="app">
    <header>
        <div class="brand"><i class="fas fa-bolt" style="color:var(--neon-cyan)"></i> devandish</div>
        <div class="uid-badge">ID: <span><?php echo $user_id; ?></span></div>
    </header>

    <div id="chat-area"></div>

    <div class="input-area">
        <div id="reply-bar" class="preview-bar">
            <span id="reply-preview"></span>
            <i class="fas fa-times" onclick="cancelReply()" style="cursor:pointer; padding:5px"></i>
        </div>
        <div id="file-bar" class="preview-bar file">
            <span id="file-preview"></span>
            <i class="fas fa-times" onclick="cancelFile()" style="cursor:pointer; padding:5px"></i>
        </div>

        <form class="input-row" id="form">
            <input type="file" id="file-input" value="فایل" style="display:none" >
            <div class="input-wrapper">
                <input type="text" id="input" placeholder="پیام..." autocomplete="off">
                <button type="button" class="btn-attach" onclick="document.getElementById('file-input').click()">
                    <svg viewBox="0 0 35 35" width="20" height="20" fill="#fff"><path d="M18 34.75a11.32 11.32 0 0 1-11.31-11.3V8a7.78 7.78 0 0 1 15.56 0v14.49a4.58 4.58 0 1 1-9.15 0V9.29a1.25 1.25 0 0 1 2.5 0v13.2a2.08 2.08 0 1 0 4.15 0V8A5.28 5.28 0 0 0 9.19 8v15.45a8.82 8.82 0 0 0 8.81 8.8c4.6 0 7.81-3.62 7.81-8.8V9.66a1.25 1.25 0 0 1 2.5 0v13.79C28.31 30 24 34.75 18 34.75Z"></path></svg>
                </button>
            </div>
            <button type="submit" class="btn-send"><svg width="23" height="23" viewBox="0 0 24 24" class="strdef strw2"><g><path d="M9.51002 4.23062L18.07 8.51062C21.91 10.4306 21.91 13.5706 18.07 15.4906L9.51002 19.7706C3.75002 22.6506 1.40002 20.2906 4.28002 14.5406L5.15002 12.8106C5.37002 12.3706 5.37002 11.6406 5.15002 11.2006L4.28002 9.46062C1.40002 3.71062 3.76002 1.35062 9.51002 4.23062Z"></path><path d="M5.43994 12H10.8399"></path></g></svg></button>
        </form>
    </div>
</div>

<div class="reaction-picker" id="picker">
    <button onclick="sendReaction('👍')">👍</button>
    <button onclick="sendReaction('👎')">👎</button>
    <button onclick="sendReaction('❤️')">❤️</button>
    <button onclick="sendReaction('💔')">💔</button>
    <button onclick="sendReaction('🔥')">🔥</button>
</div>

<script>

    if ("Notification" in window && Notification.permission === "default") {
        Notification.requestPermission();
    }

    const chatArea = document.getElementById('chat-area');
    const form = document.getElementById('form');
    const input = document.getElementById('input');
    const fileInput = document.getElementById('file-input');
    const picker = document.getElementById('picker');
    const overlay = document.getElementById('overlay');
    const toast = document.getElementById('toast');
    const myId = "<?php echo $user_id; ?>";
    const scriptName = window.location.pathname.split('/').pop() || 'index.php';
    let lastMsgCount = 0;
    let replyData = null;
    let currentMsgId = null;
    let knownMessages = new Set(); // Track rendered messages for smart updates

    // Particles
    function createParticles() {
        const container = document.getElementById('particles');
        const colors = ['var(--neon-cyan)', 'var(--neon-purple)', 'var(--neon-pink)'];
        for(let i=0; i<15; i++){
            let p = document.createElement('div');
            p.className = 'particle';
            p.style.left = Math.random()*100 + '%';
            p.style.width = (Math.random()*5+2)+'px';
            p.style.height = p.style.width;
            p.style.background = colors[Math.floor(Math.random()*3)];
            p.style.animationDuration = (Math.random()*10+10)+'s';
            p.style.animationDelay = (Math.random()*5)+'s';
            container.appendChild(p);
        }
    }
    createParticles();

    // Toast
    function showToast(msg) {
        toast.textContent = msg;
        toast.style.opacity = '1';
        setTimeout(() => toast.style.opacity = '0', 3000);
    }
    function copyMessage(text){
        navigator.clipboard.writeText(text);
        showToast('کپی شد 📋');
    }
    // Interactions
    window.setReply = (id, user, text) => {
        replyData = { id, user, text };
        document.getElementById('reply-preview').innerText = `پاسخ به ${user}: ${text.substring(0,30)}...`;
        document.getElementById('reply-bar').style.display = 'flex';
        input.focus();
    };

    window.cancelReply = () => {
        replyData = null;
        document.getElementById('reply-bar').style.display = 'none';
    };

    fileInput.addEventListener('change', () => {
        if(fileInput.files.length > 0) {
            document.getElementById('file-preview').innerText = fileInput.files[0].name;
            document.getElementById('file-bar').style.display = 'flex';
        }
    });
    window.cancelFile = () => {
        fileInput.value = '';
        document.getElementById('file-bar').style.display = 'none';
    };

    // Reaction Picker Logic
    window.openPicker = (e, msgId) => {
        e.stopPropagation();
        currentMsgId = msgId;

        // Smart Positioning
        const rect = e.currentTarget.getBoundingClientRect();
        const pickerWidth = 220; // Approx width

        let left = rect.left + (rect.width / 2) - (pickerWidth / 2);
        // Boundary checks
        if (left < 10) left = 10;
        if (left + pickerWidth > window.innerWidth - 10) left = window.innerWidth - pickerWidth - 10;

        picker.style.left = left + 'px';
        // Show above or below depending on space
        if (rect.top < 100) picker.style.top = (rect.bottom + 10) + 'px';
        else picker.style.top = (rect.top - 60) + 'px';

        picker.classList.add('show');
        overlay.classList.add('show');
    };

    window.closePicker = () => {
        picker.classList.remove('show');
        overlay.classList.remove('show');
        currentMsgId = null;
    };

    window.sendReaction = (emoji) => {
        if (!currentMsgId) return;
        const fd = new FormData();
        fd.append('reaction', emoji);
        fd.append('msg_id', currentMsgId);
        fetch(scriptName, { method: 'POST', body: fd }).then(fetchMessages);
        closePicker();
    };

    // Submit with Optimistic UI
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const txt = input.value.trim();
        const file = fileInput.files[0];
        if (!txt && !file) return;

        // UI Updates
        input.value = '';
        cancelReply();
        cancelFile();

        // Optimistic Render (Only text)
        if (txt && !file) {
            const tempMsg = {
                id: 'temp-' + Date.now(),
                user: myId,
                text: txt,
                time: '...',
                reply: replyData,
                reactions: []
            };
            //renderMessage(tempMsg, true);
        }

        const fd = new FormData();
        fd.append('msg_base64',btoa(encodeURIComponent(txt)))
        fd.append('file',file)
        fetch(scriptName, { method: 'POST', body: fd })
            .then(r => r.text())
            .then(raw => {
                if (raw.includes("SAVED")) fetchMessages();
                else showToast('خطا در ارسال');
            });
    });

    // HTML Generation helpers
    function esc(t) { return t.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

    function renderMessage(m, scroll = false) {
        const isMe = m.user === myId;
        const safeText = (m.text || '').replace(/'/g, "\\'");
        const replyBtn = `
<button class="btn-reply-msg" onclick="event.stopPropagation(); setReply('${m.id}', '${m.user}', '${safeText}')">
    <svg width="16" height="16" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="2">
        <path d="M9 17l-5-5 5-5"/>
        <path d="M4 12h11a4 4 0 0 1 4 4v1"/>
    </svg>
</button>
<button class="btn-reply-msg" onclick="event.stopPropagation(); copyMessage('${safeText}')">
    <svg width="16" height="16" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="2">
        <rect x="9" y="9" width="13" height="13" rx="2"/>
        <rect x="3" y="3" width="13" height="13" rx="2"/>
    </svg>
</button>
`;
        let replyHtml = '';
        if (m.reply) {
            replyHtml = `<div class="reply-bubble"><span class="r-user">${m.reply.user}</span><span class="r-text">${esc(m.reply.text)}</span></div>`;
        }

        let fileHtml = '';
        if (m.file) {
            if (['jpg','jpeg','png','gif'].includes(m.file.type)) {
                fileHtml = `<a href="${m.file.path}" target="_blank"><img src="${m.file.path}" class="img-thumb"></a>`;
            } else {
                fileHtml = `<a href="${m.file.path}" download class="file-box"><i class="fas fa-file"></i><span class="file-name">${m.file.name}</span></a>`;
            }
        }

        let reactionsHtml = '';
        if (m.reactions && Object.keys(m.reactions).length > 0) {
            const chips = Object.entries(m.reactions).map(([emoji, users]) => {
                if (users.length === 0) return '';
                const active = users.includes(myId) ? 'active' : '';
                return `<span class="reaction-chip ${active}" onclick="event.stopPropagation(); sendReaction('${emoji}')">${emoji} ${users.length}</span>`;
            }).join('');
            if (chips) reactionsHtml = `<div class="reactions-row">${chips}</div>`;
        }

        // The Reply Button Logic

        const html = `
        <div class="msg-meta">
            <span>${isMe ? 'خودم' : m.user} • ${m.time}</span>
            ${replyBtn}
        </div>
        ${replyHtml}
        ${m.text ? `<div>${esc(m.text)}</div>` : ''}
        ${fileHtml}
        ${reactionsHtml}
    `;

        // Smart Update
        const existingEl = document.querySelector(`.msg-wrapper[data-id="${m.id}"]`);
        if (existingEl) {
            // Only update content inside .msg to keep animation stable
            if (existingEl.querySelector('.msg').innerHTML !== html) {
                existingEl.querySelector('.msg').innerHTML = html;
            }
        } else {
            // Append New
            const div = document.createElement('div');
            div.className = `msg-wrapper ${isMe ? 'me' : ''}`;
            div.dataset.id = m.id;
            div.innerHTML = `<div class="msg" onclick="openPicker(event, '${m.id}')">${html}</div>`;
            chatArea.appendChild(div);
            if (scroll) chatArea.scrollTop = chatArea.scrollHeight;
        }
    }

    function fetchMessages() {
        fetch(scriptName + '?fetch=1&t=' + Date.now())
            .then(r => r.json())
            .then(data => {
                if (data.length === 0) {
                    chatArea.innerHTML = '<div class="empty-state"><i class="fas fa-wind"></i><p>پیامی نیست</p></div>';
                    return;
                }

                // Remove 'empty state' if exists
                //if (chatArea.querySelector('.empty-state')) chatArea.innerHTML = '';


                if ("Notification" in window && Notification.permission === "granted") {

                    if (!window._lastNotifiedId) {
                        window._lastNotifiedId = data.length ? data[data.length - 1].id : null;
                    }

                    const last = data[data.length - 1];

                    if (

                        last &&
                        last.id !== window._lastNotifiedId &&
                        last.user !== myId &&
                        document.hidden
                    ) {
                        //console.log('Try Notification', Notification.permission, document.hidden, window._lastNotifiedId);

                        if ("Notification" in window && Notification.permission === "granted" && document.hidden) {
                            const n = new Notification("پیام جدید 💬", {
                                body: last.text || 'فایل جدید',
                                icon: "/favicon.ico"
                            });
                            n.onclick = () => window.focus();
                            window._lastNotifiedId = last.id;
                            //console.log('Notification sent!');
                        }
                    }
                }



                if (data.length === 0) {
                    chatArea.innerHTML = '<div class="empty-state"><i class="fas fa-wind"></i><p>پیامی نیست</p></div>';
                    return;
                }

                // Remove 'empty state' if exists
                if (chatArea.querySelector('.empty-state')) chatArea.innerHTML = '';

                data.forEach(m => {
                    renderMessage(m, false); // scroll=false
                    knownMessages.add(m.id);
                });

                // ===== Scroll to last message on first load =====
                if (!window._chatFirstLoadDone) {
                    chatArea.scrollTop = chatArea.scrollHeight;
                    window._chatFirstLoadDone = true;
                }

                // Auto scroll only if near bottom
                else if (chatArea.scrollTop + chatArea.clientHeight >= chatArea.scrollHeight - 60) {
                    chatArea.scrollTop = chatArea.scrollHeight;
                }
            });
    }



    fetchMessages();
    setInterval(fetchMessages, 2000);
</script>
</body>
</html>