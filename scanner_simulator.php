<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ATTENDANCE TERMINAL | Professional Suite</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --bg-dark: #07090d;
            --card-bg: #12151c;
            --accent: #3b82f6;
            --accent-glow: rgba(59, 130, 246, 0.5);
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --status-in: #10b981;
            --status-out: #ef4444;
            --status-wait: #f59e0b;
            --border: rgba(255, 255, 255, 0.05);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-dark);
            color: var(--text-primary);
            font-family: 'Outfit', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background-image: 
                radial-gradient(circle at 10% 10%, rgba(59, 130, 246, 0.08) 0%, transparent 40%),
                radial-gradient(circle at 90% 90%, rgba(59, 130, 246, 0.08) 0%, transparent 40%);
            padding: 40px;
        }

        .main-container {
            display: flex;
            align-items: stretch;
            gap: 40px;
            max-width: 1200px;
            width: 100%;
            height: 750px;
        }

        /* Shared Card Styles */
        .glass-card {
            background: var(--card-bg);
            border-radius: 40px;
            border: 2px solid #1e293b;
            box-shadow: 0 40px 100px rgba(0,0,0,0.8);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Terminal Card (Left) */
        .terminal-card {
            flex: 1.2;
            position: relative;
        }

        /* Activity Card (Right) */
        .activity-card {
            flex: 0.8;
            background: rgba(18, 21, 28, 0.6);
            backdrop-filter: blur(20px);
        }

        /* Header Styles */
        .card-header {
            padding: 40px 40px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .clock-display {
            font-family: 'JetBrains Mono', monospace;
            font-size: 3.5rem;
            font-weight: 500;
            color: var(--text-primary);
            letter-spacing: 2px;
            line-height: 1;
            margin-bottom: 10px;
        }

        .date-display {
            color: var(--text-secondary);
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        /* Content Area Info */
        .content-area {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            position: relative;
        }

        .idle-display { text-align: center; animation: fadeIn 0.6s ease; }
        
        .logo-circle {
            width: 180px;
            height: 180px;
            margin: 0 auto 30px;
            padding: 20px;
            background: #ffffff;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
            border: 4px solid rgba(59, 130, 246, 0.1);
        }
        .logo-circle img { width: 100%; height: 100%; object-fit: contain; }

        .title-text {
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: 1px;
            margin-bottom: 8px;
            color: var(--text-secondary);
            text-transform: uppercase;
        }
        .status-text {
            color: #475569;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 3px;
        }

        /* Employee Result Display */
        .result-display { text-align: center; width: 100%; display: none; }
        .employee-avatar {
            width: 140px;
            height: 140px;
            background: #1e293b;
            border-radius: 50%;
            margin: 0 auto 20px;
            border: 5px solid #0f172a;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }
        .employee-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .employee-avatar i { font-size: 80px; color: var(--text-secondary); line-height: 130px; }

        .employee-name { font-size: 2.2rem; font-weight: 800; margin-bottom: 5px; color: white; }
        .badge-status {
            display: inline-block;
            padding: 8px 24px;
            border-radius: 100px;
            font-weight: 800;
            font-size: 1rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 20px;
            color: white;
        }
        .badge-in { background: var(--status-in); }
        .badge-out { background: var(--status-out); }
        .badge-wait { background: var(--status-wait); }
        .badge-pending { background: var(--status-wait); }
        .badge-error { background: var(--danger); }

        /* Footer Input */
        .card-footer {
            padding: 30px 50px 50px;
            background: rgba(0,0,0,0.1);
        }

        .rfid-box {
            width: 100%;
            padding: 22px;
            background: #0d1117;
            border: 2px solid #1e293b;
            border-radius: 25px;
            color: var(--accent);
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.5rem;
            text-align: center;
            letter-spacing: 6px;
            outline: none;
            transition: all 0.3s ease;
            box-shadow: inset 0 2px 10px rgba(0,0,0,0.5);
        }
        .rfid-box:focus {
            border-color: var(--accent);
            box-shadow: 0 0 20px rgba(59, 130, 246, 0.2), inset 0 2px 10px rgba(0,0,0,0.5);
        }
        .rfid-box::placeholder { letter-spacing: 2px; font-size: 1.1rem; color: #334155; }

        .activity-list-container {
            flex-grow: 1;
            overflow-y: scroll;
            padding: 20px 30px;
            scroll-behavior: smooth;
            scrollbar-gutter: stable;
            display: flex;
            flex-direction: column;
            gap: 12px;
            height: 0; /* Allow flex to take remaining space exactly */
            min-height: 0;
            scrollbar-width: thin;
        }
        
        /* Ensure the activity card maintains its structure */
        .activity-card {
            flex: 0.8;
            background: rgba(18, 21, 28, 0.6);
            backdrop-filter: blur(20px);
            display: flex;
            flex-direction: column;
        }

        .activity-header-label {
            padding: 30px 30px 10px;
            margin-top: 0;
            border-bottom: 1px solid var(--border);
            color: var(--text-secondary);
            font-weight: 800;
            letter-spacing: 2px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        .activity-header-label i { color: var(--accent); }

        .log-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border-radius: 22px;
            margin-bottom: 0;
            background: rgba(255,255,255,0.02);
            border: 1px solid transparent;
            height: 82px; /* Fixed height for visual stability */
            flex-shrink: 0;
            transition: all 0.3s ease;
        }

        /* Only animate truly new items */
        .log-item.new-entry {
            animation: slideInRight 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            background: rgba(59, 130, 246, 0.1);
            border-color: var(--accent);
        }

        .activity-footer {
            padding: 20px 40px;
            border-top: 1px solid var(--border);
            text-align: right;
            flex-shrink: 0;
        }

        .log-photo { width: 50px; height: 50px; border-radius: 12px; background: #1e293b; overflow: hidden; flex-shrink: 0; }
        .log-photo img { width: 100%; height: 100%; object-fit: cover; }
        .log-photo i { font-size: 24px; color: var(--text-secondary); line-height: 50px; display: block; text-align: center; }
        
        .log-info { flex: 1; min-width: 0; }
        .log-name { font-weight: 700; font-size: 1.05rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #f1f5f9; margin-bottom: 2px; }
        .log-meta { display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: var(--text-secondary); }
        .log-badge { padding: 4px 10px; border-radius: 8px; font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; }

        /* Interactive Transitions */
        .terminal-card.status-in { border-color: var(--status-in); box-shadow: 0 0 60px rgba(16, 185, 129, 0.2); }
        .terminal-card.status-out { border-color: var(--status-out); box-shadow: 0 0 60px rgba(239, 68, 68, 0.2); }
        .terminal-card.status-wait { border-color: var(--status-wait); box-shadow: 0 0 60px rgba(245, 158, 11, 0.2); }
        .terminal-card.error { border-color: var(--danger); box-shadow: 0 0 60px rgba(239, 68, 68, 0.2); }

        /* Scrollbar */
        .activity-list-container::-webkit-scrollbar { width: 6px; }
        .activity-list-container::-webkit-scrollbar-track { background: transparent; }
        .activity-list-container::-webkit-scrollbar-thumb { background: rgba(59, 130, 246, 0.1); border-radius: 10px; }
        .activity-list-container::-webkit-scrollbar-thumb:hover { background: rgba(59, 130, 246, 0.2); }

        /* Animation */
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideInRight { 
            from { opacity: 0; transform: translateX(30px); } 
            to { opacity: 1; transform: translateX(0); } 
        }
        @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        .spin { animation: spin 1s linear infinite; display: inline-block; }

        .back-btn {
            position: fixed; top: 30px; left: 30px; color: var(--text-secondary);
            text-decoration: none; display: flex; align-items: center; gap: 8px;
            font-weight: 700; padding: 12px 20px; border-radius: 15px;
            background: rgba(255,255,255,0.03); border: 1px solid var(--border);
            transition: 0.3s;
        }
        .back-btn:hover { color: white; border-color: var(--accent); background: rgba(59, 130, 246, 0.1); }

        @media (max-width: 1000px) {
            .main-container { flex-direction: column; height: auto; align-items: center; }
            .activity-card { width: 600px; height: 600px; }
            .terminal-card { width: 600px; height: 750px; }
        }
    </style>
</head>
<body>


<div class="main-container">
    <!-- LEFT: Terminal Card -->
    <div class="glass-card terminal-card" id="terminal-card">
        <div class="card-header">
            <div class="clock-display" id="clock">00:00:00</div>
            <div class="date-display" id="date">LOADING DATE...</div>
        </div>

        <div class="content-area">
            <!-- Idle Template -->
            <div class="idle-display" id="idle-ui">
                <div class="logo-circle">
                    <img src="admin/includes/image/top.png" alt="SRC Logo">
                </div>
                <h2 class="title-text">Attendance Terminal</h2>
                <p class="status-text">Ready to scan card</p>
            </div>

            <!-- Result Template -->
            <div class="result-display" id="result-ui">
                <div id="badge-type" class="badge-status badge-in">TIME IN</div>
                <div class="employee-avatar" id="emp-avatar">
                    <i class="bi bi-person-circle"></i>
                </div>
                <h1 class="employee-name" id="emp-name">EMPLOYEE NAME</h1>
                <span style="font-family: 'JetBrains Mono'; color: var(--accent); font-size: 1.4rem;" id="res-time">00:00:00 AM</span>
            </div>
        </div>

        <div class="card-footer">
            <form id="scan-form">
                <input type="text" id="rfid-input" class="rfid-box" 
                       placeholder="Tap your ID in RFID Scanner" autocomplete="off" autofocus>
            </form>
        </div>
    </div>

    <!-- RIGHT: Activity Card -->
    <div class="glass-card activity-card">
        <div class="activity-header-label">
            <i class="bi bi-clock-history"></i> RECENT ACTIVITY (TODAY)
        </div>
        <div class="activity-list-container" id="activity-log">
            <!-- Items injected by JS -->
            <div class="text-center py-5 opacity-25">
                <i class="bi bi-arrow-repeat spin"></i>
                <p>Establishing sync...</p>
            </div>
        </div>
        <div class="activity-footer">
            <span class="text-muted small fw-bold">LAST 10 ENTRIES</span>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    // Clock System
    function tick() {
        const d = new Date();
        $('#clock').text(d.toLocaleTimeString('en-US', { hour12: true, hour: '2-digit', minute: '2-digit', second: '2-digit' }));
        $('#date').text(d.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }));
    }
    setInterval(tick, 1000); tick();

    const $input = $('#rfid-input');
    const $card = $('#terminal-card');
    const $idle = $('#idle-ui');
    const $result = $('#result-ui');
    let clearTimer = null;
    let lastRecordedId = null;

    $(document).on('click', () => $input.focus());
    $input.focus();

    function backToIdle() {
        $result.fadeOut(300, () => {
            $idle.fadeIn(300);
            $card.removeClass('status-in status-out status-wait error');
            $input.val('').focus();
        });
    }

    async function syncActivity() {
        try {
            const res = await $.get('get_recent_scans.php');
            if (res.success) {
                if (res.data.length === 0) {
                    $('#activity-log').html('<div class="text-center opacity-50 py-5" style="margin-top: 100px;">' +
                        '<i class="bi bi-info-circle opacity-20 d-block fs-1 mb-3"></i>' +
                        'No scans yet today</div>');
                    lastRecordedId = null;
                    return;
                }

                const latestId = res.data[0].LogID;
                if (latestId === lastRecordedId) return; // Visual stability: don't redraw if nothing changed

                let html = '';
                res.data.forEach(log => {
                    const time = new Date(log.LogTime).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: true });
                    const photo = log.photo_path ? `<img src="${log.photo_path}" loading="lazy">` : '<i class="bi bi-person-fill"></i>';
                    
                    // Only apply animation class to truly new entries since the last sync
                    const isNew = (lastRecordedId && parseInt(log.LogID) > parseInt(lastRecordedId)) ? 'new-entry' : '';
                    const bClass = log.LogType === 'IN' ? 'badge-in' : (log.LogType === 'OUT' ? 'badge-out' : 'badge-wait');

                    html += `
                        <div class="log-item ${isNew}">
                            <div class="log-photo">${photo}</div>
                            <div class="log-info">
                                <div class="log-name">${log.FirstName} ${log.LastName}</div>
                                <div class="log-meta">
                                    <span><i class="bi bi-clock me-1"></i>${time}</span>
                                    <span class="log-badge ${bClass}">${log.LogType}</span>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                $('#activity-log').html(html);
                lastRecordedId = latestId;
            }
        } catch(e) {
            console.error("Sync error:", e);
        }
    }
    setInterval(syncActivity, 3000); syncActivity();

    $('#scan-form').on('submit', async function(e) {
        e.preventDefault();
        const rfid = $input.val().trim();
        if(!rfid) return;

        if(clearTimer) clearTimeout(clearTimer);
        $input.prop('disabled', true);

        try {
            const res = await $.post('scan_rfid.php', { RFIDCode: rfid });
            if (res.success) {
                $idle.hide(); $result.show();
                
                const $b = $('#badge-type').removeClass('badge-in badge-out badge-wait badge-pending badge-error error');
                $card.removeClass('status-in status-out status-wait error');

                if (res.status === 'COOLDOWN') {
                    $('#emp-name').text('STABILIZING...');
                    $('#emp-avatar').html('<i class="bi bi-clock-history" style="color: var(--status-wait)"></i>');
                    $('#res-time').text(res.message);
                    $b.addClass('badge-wait').text('WAITING');
                    $card.addClass('status-wait');
                } else {
                    $('#emp-name').text(res.employee);
                    $('#res-time').text(new Date(res.time).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true }));
                    
                    // Update Photo
                    const photoHtml = res.photo ? `<img src="${res.photo}" alt="Employee Photo">` : '<i class="bi bi-person-circle"></i>';
                    $('#emp-avatar').html(photoHtml);

                    if(res.status === 'IN') { 
                        $b.addClass('badge-in').text('TIME IN'); 
                        $card.addClass('status-in'); 
                    } else if(res.status === 'OUT') { 
                        $b.addClass('badge-out').text('TIME OUT'); 
                        $card.addClass('status-out'); 
                    } else { 
                        $b.addClass('badge-pending').text(res.status); 
                        $card.addClass('status-in'); // Default to green for other valid states
                    }
                    
                    syncActivity();
                }
            } else {
                $idle.hide(); $result.show();
                $('#emp-name').text(res.message || 'ACCESS DENIED');
                $('#emp-avatar').html('<i class="bi bi-person-circle"></i>');
                $('#badge-type').removeClass('badge-in badge-out badge-wait badge-pending').addClass('badge-error').text('ERROR');
                $('#res-time').text('Please try again');
                $card.addClass('error');
            }
        } catch(e) {
            $idle.hide(); $result.show(); 
            $('#emp-name').text('OFFLINE'); 
            $('#emp-avatar').html('<i class="bi bi-person-circle"></i>');
            $card.addClass('error');
        } finally {
            $input.prop('disabled', false).val('');
            clearTimer = setTimeout(backToIdle, 4000);
        }
    });
</script>
</body>
</html>
