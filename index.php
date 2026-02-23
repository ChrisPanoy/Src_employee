<!DOCTYPE html>
<html lang="en">
<script>
    (function() {
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
    })();
</script>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Attendance Monitor</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --bg-body: #f8fafc;
            --bg-card: #ffffff;
            --text-main: #0f172a;
            --text-dim: #64748b;
            --color-in: #10b981;
            --color-out: #ef4444;
            --color-outside: #f59e0b;
            --color-travel: #3b82f6;
            --glow-in: rgba(16, 185, 129, 0.15);
            --header-bg: linear-gradient(to right, #ffffff, #f1f5f9);
            --border-color: #e2e8f0;
            
            /* Fixed 10-Column Grid Sizing */
            --grid-cols: 10;
            --grid-gap: 12px;
            --header-h: 80px;
            --profile-size: 80px;
            --font-name: 0.85rem;
            --font-meta: 0.65rem;
        }

        [data-theme="dark"] {
            --bg-body: #0a0e14;
            --bg-card: #151b23;
            --text-main: #ffffff;
            --text-dim: #8b949e;
            --color-in: #238636;
            --color-out: #da3633;
            --color-outside: #d29922;
            --color-travel: #1f6feb;
            --glow-in: rgba(35, 134, 54, 0.4);
            --header-bg: linear-gradient(to right, #161b22, #0d1117);
            --border-color: #30363d;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            overflow: hidden;
            height: 100vh;
            display: flex;
            flex-direction: column;
            /* Prevent shift on scrollbar toggle if it ever happens */
            scrollbar-gutter: stable;
        }

        header {
            height: var(--header-h);
            padding: 0 40px;
            background: var(--header-bg);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--border-color);
            flex-shrink: 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            z-index: 100;
        }

        .title-group h1 {
            font-size: var(--font-title);
            font-weight: 800;
            letter-spacing: -1px;
            color: #58a6ff;
            line-height: 1;
        }

        .title-group p {
            color: var(--text-dim);
            font-size: clamp(0.9rem, 1.5vw, 1.2rem);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .live-clock {
            text-align: right;
            min-width: 250px; /* Prevent header shifting as clock changes */
        }

        #current-time {
            font-size: var(--font-clock);
            font-weight: 800;
            display: block;
            line-height: 1;
            color: var(--text-main);
            font-variant-numeric: tabular-nums;
        }

        #current-date {
            color: var(--text-dim);
            font-size: clamp(0.9rem, 1.5vw, 1.2rem);
            font-weight: 600;
        }

        .fullscreen-btn, .theme-btn {
            background: var(--bg-body);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            padding: 12px;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            width: 48px;
            height: 48px;
        }
        
        .fullscreen-btn:hover, .theme-btn:hover, .monitor-btn:hover {
            background: #58a6ff;
            color: white;
            transform: scale(1.1);
        }

        /* TV Mode Styles */
        body.tv-mode-active { background-color: var(--bg-body); }
        body.tv-mode-active header { background: var(--header-bg); height: 80px; padding: 0 30px; border-bottom: 2px solid var(--border-color); }
        body.tv-mode-active .title-group h1 { color: #58a6ff; font-size: 1.8rem; }
        body.tv-mode-active .title-group p, body.tv-mode-active .dept-header { display: none; }
        body.tv-mode-active main { padding: 15px; background: var(--bg-card); margin: 15px; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); overflow-y: auto; height: auto; flex: 1; }
        body.tv-mode-active #dashboard { height: 100%; display: flex; flex-direction: column; gap: 20px; }
        
        /* Unified Grid for TV mode - Limit to 15 columns */
        body.tv-mode-active {
            --grid-cols: 15;
            --grid-gap: 8px;
        }

        .status-grid { 
            display: grid; 
            grid-template-columns: repeat(var(--grid-cols), 1fr); 
            gap: var(--grid-gap); 
            width: 100%;
            margin-bottom: 30px;
        }

        body.tv-mode-active .status-grid { 
            margin-bottom: 20px;
        }

        /* Hide Travel and Business from summary bar in TV Mode */
        body.tv-mode-active .s-travel,
        body.tv-mode-active .s-business {
            display: none !important;
        }

        /* Bottom Panels matching reference */
        .tv-bottom-panels { display: none; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: auto; padding-top: 20px; border-top: 1px solid #e2e8f0; }
        body.tv-mode-active .tv-bottom-panels { display: grid; }
        .tv-panel { background: #f8fafc; border-radius: 15px; padding: 15px; border: 1px solid #e2e8f0; min-height: 120px; }
        .tv-panel h3 { font-size: 0.9rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
        .tv-panel-content { display: flex; flex-wrap: wrap; gap: 10px; color: #94a3b8; font-size: 0.85rem; font-weight: 600; justify-content: center; align-items: center; height: 100%; }
        .tv-panel-content .mini-card { background: white; padding: 5px 12px; border-radius: 8px; border: 1px solid #e2e8f0; color: #0f172a; display: flex; align-items: center; gap: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.03); }
        .tv-panel-content .mini-avatar { width: 24px; height: 24px; border-radius: 50%; object-fit: cover; }
        /* =================================================
           TV MODE CARD — Refined Modern Design
           White bg, thin status border, accent strip,
           color-coded photo ring, hover tooltip for logs
        ================================================= */
        body.tv-mode-active .emp-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 10px 4px 8px;
            width: 120px;
            height: 200px;
            flex-direction: column;
            gap: 2px;
            transition: box-shadow 0.2s ease, transform 0.2s ease;
            box-shadow: 0 2px 6px rgba(0,0,0,0.2);
            overflow: hidden;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }
        body.tv-mode-active .emp-card:hover {
            box-shadow: 0 8px 28px rgba(0,0,0,0.13);
            transform: translateY(-3px);
            z-index: 100;
        }
        /* Top accent strip */
        body.tv-mode-active .emp-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; border-radius: 14px 14px 0 0; background: #cbd5e1; }
        body.tv-mode-active .emp-card.status-in::before       { background: #22c55e; }
        body.tv-mode-active .emp-card.status-out::before      { background: #ef4444; }
        body.tv-mode-active .emp-card.status-absent::before   { background: #94a3b8; }
        body.tv-mode-active .emp-card.status-outside::before  { background: #f59e0b; }
        body.tv-mode-active .emp-card.status-travel::before   { background: #3b82f6; }
        body.tv-mode-active .emp-card.status-business::before { background: #f97316; }
        /* Photo ring per status */
        body.tv-mode-active .profile-container { width: 60px; height: 60px; min-width: 60px; min-height: 60px; margin-bottom: 6px; border-width: 3px; border-color: #cbd5e1; }
        body.tv-mode-active .emp-card.status-in      .profile-container { border-color: #22c55e; box-shadow: 0 0 0 3px rgba(34,197,94,0.15); }
        body.tv-mode-active .emp-card.status-out     .profile-container { border-color: #ef4444; }
        body.tv-mode-active .emp-card.status-outside .profile-container { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,158,11,0.15); }
        body.tv-mode-active .emp-card.status-travel  .profile-container { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.15); }
        body.tv-mode-active .emp-card.status-business .profile-container { border-color: #f97316; box-shadow: 0 0 0 3px rgba(249,115,22,0.15); }
        body.tv-mode-active .emp-card.status-absent  .profile-container { border-color: #94a3b8; filter: grayscale(0.5); }
        /* Typography — text scales with theme */
        body.tv-mode-active .emp-info h2 { 
            font-size: 1.05rem; 
            font-weight: 800; 
            color: var(--text-main); 
            margin-bottom: 0px; 
            line-height: 1.0; 
            white-space: normal;
            word-wrap: break-word;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            height: 2.1rem; 
            width: 100%;
            padding: 0 2px;
            letter-spacing: -0.2px;
        }
        body.tv-mode-active .emp-info .dept { 
            font-size: 0.58rem; 
            color: #3b82f6; 
            text-transform: uppercase; 
            font-weight: 700; 
            margin-bottom: 1px;
            white-space: normal;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        body.tv-mode-active .emp-info .pos { 
            font-size: 0.55rem; 
            color: #94a3b8; 
            margin-bottom: 2px;
            white-space: normal;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        /* Status badge */
        body.tv-mode-active .status-badge { display: inline-flex !important; padding: 2px 9px; font-size: 0.6rem; height: auto; min-height: auto; margin-bottom: 4px; box-shadow: none; border-radius: 30px; font-weight: 800; letter-spacing: 0.3px; }
        /* Scan time chip */
        body.tv-mode-active .last-seen { font-size: 0.62rem; color: #64748b; font-weight: 700; background: #f1f5f9; border: none; padding: 2px 8px; border-radius: 6px; min-height: auto; }
        /* =================================================
           HOVER TOOLTIP — TIME IN / TIME OUT
           Appears above the card, smooth fade
        ================================================= */
        body.tv-mode-active .time-records-popup {
            display: block !important;
            position: absolute;
            bottom: calc(100% + 10px);
            left: 50%;
            transform: translateX(-50%) translateY(6px);
            width: 185px;
            background: #0f172a;
            border-radius: 12px;
            padding: 12px 14px;
            box-shadow: 0 10px 35px rgba(0,0,0,0.22);
            z-index: 999;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.18s ease, transform 0.18s ease;
            border: 1px solid rgba(255,255,255,0.07);
        }
        body.tv-mode-active .time-records-popup::after {
            content: '';
            position: absolute;
            bottom: -6px; left: 50%;
            transform: translateX(-50%);
            width: 12px; height: 6px;
            background: #0f172a;
            clip-path: polygon(0 0, 100% 0, 50% 100%);
        }
        body.tv-mode-active .emp-card:hover .time-records-popup { opacity: 1; transform: translateX(-50%) translateY(0); pointer-events: auto; }
        body.tv-mode-active .record-item { padding-bottom: 7px; border-bottom: 1px solid rgba(255,255,255,0.07); justify-content: space-between; }
        body.tv-mode-active .record-item:last-child { border-bottom: none; padding-bottom: 0; }
        body.tv-mode-active .record-label { font-size: 0.65rem; color: #64748b; }
        body.tv-mode-active .record-time  { font-size: 0.88rem; font-weight: 800; color: #60a5fa; }
        body.tv-mode-active .record-time.none { font-size: 0.75rem; color: #475569; font-weight: 500; }

        
        .tv-legend { display: none; align-items: center; gap: 20px; margin-right: 20px; font-weight: 600; }
        body.tv-mode-active .tv-legend { display: flex; }
        .legend-item { display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: #475569; }
        .legend-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
        .dot-in { background: #22c55e; }
        .dot-out { background: #94a3b8; }
        .dot-outside { background: #f59e0b; }

        /* Summary Bar rebalancing for TV Mode */
        body.tv-mode-active .summary-bar {
            justify-content: center;
            padding: 15px 30px;
            gap: 20px;
        }

        /* Status Summary Bar */
        .summary-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 15px;
            padding: 20px 40px;
            background: var(--bg-card);
            border-bottom: 2px solid var(--border-color);
            z-index: 90;
        }

        .summary-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 15px;
            border-radius: 12px;
            background: var(--bg-body);
            border: 1px solid var(--border-color);
            transition: transform 0.2s;
        }

        .summary-card:hover { font-weight: bold; transform: scale(1.02); }

        .summary-icon {
            font-size: 1.5rem;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            color: white;
        }

        .summary-info { display: flex; flex-direction: column; }
        .summary-label { font-size: 0.7rem; font-weight: 800; text-transform: uppercase; color: var(--text-dim); line-height: 1; margin-bottom: 2px; }
        .summary-count { font-size: 1.4rem; font-weight: 800; line-height: 1; color: var(--text-main); font-variant-numeric: tabular-nums; }

        .s-in .summary-icon { background: var(--color-in); }
        .s-absent .summary-icon { background: #6e7681; }
        .s-travel .summary-icon { background: var(--color-travel); }
        .s-business .summary-icon { background: #f85149; }
        .s-outside .summary-icon { background: var(--color-outside); }
        .s-total .summary-icon { background: #58a6ff; }

        main {
            flex: 1;
            padding: clamp(15px, 3vh, 40px);
            overflow-y: auto;
            scrollbar-gutter: stable;
            position: relative;
        }

        .dept-section {
            margin-bottom: 60px;
            contain: content; /* Significant for performance and stability */
        }

        .dept-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding: 15px 0;
            border-bottom: 3px solid var(--border-color);
            position: sticky;
            top: -40px; /* Offset the main padding for a stable stick */
            background-color: var(--bg-body);
            z-index: 50;
        }

        .dept-header h2 {
            font-size: clamp(1.5rem, 3vw, 2.5rem);
            font-weight: 800;
            color: #58a6ff;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin: 0;
        }

        .dept-count {
            background: var(--border-color);
            padding: 8px 20px;
            border-radius: 50px;
            font-size: clamp(0.8rem, 1.2vw, 1.1rem);
            color: var(--text-main);
            font-weight: 700;
        }


        /* ============================================================
           STABLE EMPLOYEE CARD
           Rules applied:
           - Fixed padding (not clamp) so viewport resize never shifts pad
           - contain: layout style  — paint isolated, reflows contained
           - min-height fixed px — prevents collapse while loading
           - NO width/height/padding/margin in transition list
        ============================================================ */
        .emp-card {
            background-color: var(--bg-card);
            border: 2px solid var(--border-color);
            border-radius: 12px; /* Smoother corner for smaller cards */
            padding: 15px 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
            position: relative;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            min-height: 180px; /* Adjusted for 10-col density */
            contain: layout style;
            overflow: hidden;
            width: 100%; /* Symmetrical sizing */
        }

        .emp-card:hover {
            transform: translateY(-10px);
            border-color: #58a6ff;
            z-index: 5;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }

        .profile-container {
            width: var(--profile-size);
            height: var(--profile-size);
            min-width: var(--profile-size);
            min-height: var(--profile-size);
            border-radius: 50%;
            overflow: hidden;
            border: 3px solid var(--border-color);
            margin-bottom: 8px;
            background-color: var(--bg-body);
            flex-shrink: 0;
            position: relative;
            transition: border-color 0.3s ease;
        }

        /* Loading state placeholder */
        .profile-container::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: translateX(-100%);
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            100% { transform: translateX(100%); }
        }

        .profile-pic {
            width: 100%;
            height: 100%;
            object-fit: cover;
            /* Prevent flash on load */
            opacity: 0;
            transition: opacity 0.5s ease-in-out;
        }
        
        .profile-pic.loaded {
            opacity: 1;
        }

        /* emp-info: width:100% so truncation works, never grows card */
        .emp-info {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            overflow: hidden;
        }


        .emp-info h2 {
            font-size: var(--font-name);
            font-weight: 800;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            width: 100%;
            line-height: 1.2;
            min-height: auto;
        }

        .emp-info .dept {
            color: #58a6ff;
            font-weight: 700;
            font-size: var(--font-meta);
            text-transform: uppercase;
            margin-bottom: 2px;
            min-height: auto;
            line-height: 1.2;
            width: 100%;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        .emp-info .pos {
            color: var(--text-dim);
            font-size: var(--font-meta);
            margin-bottom: 8px;
            font-weight: 500;
            min-height: auto;
            line-height: 1.2;
            width: 100%;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 50px;
            font-weight: 800;
            font-size: 0.7rem;
            text-transform: uppercase;
            margin-bottom: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            height: 24px;
        }

        .last-seen {
            font-size: 0.7rem;
            color: var(--text-dim);
            font-weight: 800;
            background: rgba(0,0,0,0.05);
            padding: 2px 10px;
            border-radius: 6px;
            min-height: auto;
        }

        /* Fullscreen — keep 10-col grid but tighten card sizing */
        body.fullscreen-active .emp-card {
            padding: 12px 8px;
        }

        .emp-card.status-in       { border-color: var(--color-in);      box-shadow: 0 0 30px var(--glow-in); }
        .emp-card.status-out      { border-color: var(--border-color); }
        .emp-card.status-outside  { border-color: var(--color-outside); }
        .emp-card.status-travel   { border-color: var(--color-travel); }
        .emp-card.status-business { border-color: #f85149; }
        .emp-card.status-absent   { border-color: #6e7681; opacity: 0.7; }

        .badge-in      { background-color: var(--color-in);      color: white; border: 2px solid rgba(255,255,255,0.2); }
        .badge-out     { background-color: var(--color-out);     color: white; }
        .badge-outside { background-color: var(--color-outside); color: white; }
        .badge-travel  { background-color: var(--color-travel);  color: white; }
        .badge-absent  { background-color: #6e7681;              color: white; }

        /* Profile container border accents — NO transform:scale here.
           scale() on a flex child causes the container to visually overflow
           and triggers neighbor layout recalculation in some browsers. */
        .status-in      .profile-container { border-color: var(--color-in);      box-shadow: 0 0 0 4px var(--glow-in); }
        .status-outside .profile-container { border-color: var(--color-outside); }
        .status-travel  .profile-container { border-color: var(--color-travel); }
        .status-absent  .profile-container { border-color: #6e7681; filter: grayscale(1); }

        /* TV Optimization - Hide scrollbar but keep functionality */
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: var(--bg-body); }
        ::-webkit-scrollbar-thumb { background: #30363d; border-radius: 10px; border: 2px solid var(--bg-body); }
        ::-webkit-scrollbar-thumb:hover { background: #58a6ff; }

        /* Time-In/Out Hover Records */
        .time-records-popup {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(10px);
            padding: 20px;
            transform: translateY(100%);
            transition: transform 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
            z-index: 10;
            border-top: 1px solid rgba(255,255,255,0.1);
            display: flex;
            flex-direction: column;
            gap: 12px;
            text-align: left;
        }

        .emp-card:hover .time-records-popup {
            transform: translateY(0);
        }

        .record-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
            padding-bottom: 8px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .record-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .record-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            font-weight: 700;
            color: #8b949e;
            letter-spacing: 1px;
        }

        .record-time {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: 1.1rem;
            color: #58a6ff;
        }

        .record-time.none {
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 500;
        }

        [data-theme="light"] .time-records-popup {
            background: rgba(255, 255, 255, 0.98);
            border-top: 1px solid #e2e8f0;
            box-shadow: 0 -10px 30px rgba(0,0,0,0.1);
        }

        [data-theme="light"] .record-item {
            border-bottom: 1px solid #f1f5f9;
        }

        [data-theme="light"] .record-time {
            color: #0f172a;
        }

        /* Fullscreen-active adjustments for pop-up */
        body.fullscreen-active .time-records-popup {
            padding: 10px 15px;
            gap: 5px;
        }
        
        body.fullscreen-active .record-item {
            padding-bottom: 4px;
        }

        body.fullscreen-active .record-time {
            font-size: 0.9rem;
        }

        /* Responsive Fallback: Maintain 10-col feel where possible, reduce for very small screens */
        @media (max-width: 1600px) { :root { --grid-cols: 8; } }
        @media (max-width: 1200px) { :root { --grid-cols: 6; } }
        @media (max-width: 992px)  { :root { --grid-cols: 4; } }
        @media (max-width: 768px)  { :root { --grid-cols: 2; } header { padding: 0 20px; } .header-right { gap: 15px; } .fullscreen-btn { display: none; } .dept-header { position: static; } }
    </style>
</head>
<body>

<header>
    <div class="title-group">
        <h1>LIVE ATTENDANCE</h1>
        <p>Real-Time Employee Monitoring </p>
    </div>
    <div class="header-right">
        <div class="tv-legend">
            <div class="legend-item"><span class="legend-dot dot-in"></span> In</div>
            <div class="legend-item"><span class="legend-dot dot-out"></span> Out / Absent</div>
            <div class="legend-item"><span class="legend-dot dot-outside"></span> Outside</div>
        </div>
        <button class="monitor-btn theme-btn" onclick="toggleTVMode()" title="TV / Monitor Mode">
            <i class="bi bi-display"></i>
        </button>
        <div class="live-clock">
            <span id="current-time">00:00:00</span>
            <span id="current-date">Fetching date...</span>
        </div>
        <button class="theme-btn" id="theme-toggle" title="Toggle Light/Dark Mode">
            <i class="bi bi-moon-stars-fill"></i>
        </button>
        <button class="fullscreen-btn" onclick="toggleFullScreen()" title="Toggle Fullscreen">
            <i class="bi bi-arrows-fullscreen"></i>
        </button>
    </div>
</header>
<div class="summary-bar" id="summary-container">
    <!-- Real-time summary counts will be injected here -->
</div>

<main>
    <div id="dashboard">
        <div style="text-align: center; padding: 100px; font-size: 2rem; color: #8b949e;">
            <div class="spinner-border text-primary mb-3" role="status"></div>
            <div class="fw-bold">INITIALIZING SYSTEM...</div>
        </div>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="js/swal-helpers.js"></script>
<script src="js/theme.js"></script>
<script>
    let isTVMode = localStorage.getItem('tvMode') === 'true';

    function applyTVMode() {
        if (isTVMode) {
            $('body').addClass('tv-mode-active');
            $('.monitor-btn i').removeClass('bi-display').addClass('bi-grid-3x3-gap');
        } else {
            $('body').removeClass('tv-mode-active');
            $('.monitor-btn i').removeClass('bi-grid-3x3-gap').addClass('bi-display');
        }
    }

    function toggleTVMode() {
        isTVMode = !isTVMode;
        localStorage.setItem('tvMode', isTVMode);
        applyTVMode();
        fetchLiveStatus();
    }

    let fetchRetryCount = 0;
    let lastSuccessfulData = null;
    let fetchTimer = null;

    $(document).ready(() => {
        applyTVMode();
        updateClock();
        setInterval(updateClock, 1000);
        
        // Initial fetch and start interval
        startLiveStatusPolling();
    });

    function startLiveStatusPolling() {
        if (fetchTimer) clearInterval(fetchTimer);
        
        // Fetch immediately
        fetchLiveStatus();
        
        // Poll every 5 seconds
        fetchTimer = setInterval(fetchLiveStatus, 5000);
    }

    function updateClock() {
        const now = new Date();
        const timeStr = now.toLocaleTimeString('en-US', { hour12: true, hour: '2-digit', minute: '2-digit', second: '2-digit' });
        const dateStr = now.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        
        $('#current-time').text(timeStr);
        $('#current-date').text(dateStr);
    }

    function toggleFullScreen() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().catch(err => {
                console.error(`Error attempting to enable full-screen mode: ${err.message}`);
            });
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        }
    }

    // Listen for fullscreen events to toggle body class
    document.addEventListener('fullscreenchange', () => {
        if (document.fullscreenElement) {
            $('body').addClass('fullscreen-active');
        } else {
            $('body').removeClass('fullscreen-active');
        }
    });

    function fetchLiveStatus() {
        $.ajax({
            url: 'get_live_status.php',
            type: 'GET',
            dataType: 'json',
            cache: false,
            timeout: 5000, // 5 second timeout
            success: function(response) {
                if (response && response.success) {
                    lastSuccessfulData = response.data;
                    renderDashboard(response.data);
                    fetchRetryCount = 0; // Reset retry count on success
                } else {
                    console.warn('API Error:', response ? response.message : 'Unknown');
                    // If we have last successful data, keep it
                    if (lastSuccessfulData) {
                        renderDashboard(lastSuccessfulData);
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('Connection Failed:', error);
                
                // Keep the UI stable with last known data
                if (lastSuccessfulData) {
                    renderDashboard(lastSuccessfulData);
                }
                
                fetchRetryCount++;
                // Quiet background retry already handled by setInterval, 
                // but we could implement exponential backoff if needed.
            }
        });
    }

    function abbreviateDept(dept) {
        if (!dept) return '';
        let d = dept.toUpperCase();
        // Standard mapping for common departments
        const mapping = {
            'COLLEGE DEPARTMENT': 'College Dept',
            'HIGH SCHOOL DEPARTMENT': 'HS Dept',
            'ELEMENTARY DEPARTMENT': 'Elem Dept',
            'MAINTENANCE DEPARTMENT': 'Maint Dept',
            'ADMINISTRATION': 'Admin',
            'DEPARTMENT': 'Dept'
        };
        
        // Exact matches first
        if (mapping[d]) return mapping[d];
        
        // Partial replacements
        return dept
            .replace(/College/gi, 'College')
            .replace(/Department/gi, 'Dept')
            .replace(/High School/gi, 'HS')
            .replace(/Elementary/gi, 'Elem')
            .replace(/Maintenance/gi, 'Maint');
    }

    function renderDashboard(employees) {
        const $dashboard = $('#dashboard');
        const $summary = $('#summary-container');
        
        if (!employees || employees.length === 0) {
            $dashboard.html('<div style="text-align: center; padding: 100px; font-size: 2rem; color: #8b949e;">No Employee Records Found</div>');
            $summary.empty();
            return;
        }

        // Define groups and stats
        const groups = { 'COLLEGE': [], 'HIGH SCHOOL': [], 'ELEMENTARY': [], 'MAINTENANCE': [], 'OTHERS': [] };
        const stats = { total: employees.length, in: 0, absent: 0, travel: 0, business: 0, outside: 0 };

        // Process data
        employees.forEach(emp => {
            const s = emp.CurrentStatus;
            if (s === 'IN') stats.in++;
            else if (s === 'ABSENT') stats.absent++;
            else if (s === 'ON TRAVEL') stats.travel++;
            else if (s === 'OFFICIAL BUSINESS') stats.business++;
            else if (s === 'OUTSIDE' || s === 'OUT') stats.outside++;

            const dept = (emp.Department || '').toUpperCase();
            if (dept.includes('COLLEGE')) groups['COLLEGE'].push(emp);
            else if (dept.includes('HIGH SCHOOL')) groups['HIGH SCHOOL'].push(emp);
            else if (dept.includes('ELEMENTARY')) groups['ELEMENTARY'].push(emp);
            else if (dept.includes('MAINTENANCE')) groups['MAINTENANCE'].push(emp);
            else groups['OTHERS'].push(emp);
        });

        // Render Summary Bar
        const summaryHtml = `
            <div class="summary-card s-total"><div class="summary-icon"><i class="bi bi-people"></i></div><div class="summary-info"><span class="summary-label">Total</span><span class="summary-count">${stats.total}</span></div></div>
            <div class="summary-card s-in"><div class="summary-icon"><i class="bi bi-check-lg"></i></div><div class="summary-info"><span class="summary-label">Present</span><span class="summary-count">${stats.in}</span></div></div>
            <div class="summary-card s-absent"><div class="summary-icon"><i class="bi bi-x-lg"></i></div><div class="summary-info"><span class="summary-label">Absent</span><span class="summary-count">${stats.absent}</span></div></div>
            <div class="summary-card s-travel"><div class="summary-icon"><i class="bi bi-airplane"></i></div><div class="summary-info"><span class="summary-label">On Travel</span><span class="summary-count">${stats.travel}</span></div></div>
            <div class="summary-card s-business"><div class="summary-icon"><i class="bi bi-briefcase"></i></div><div class="summary-info"><span class="summary-label">Business</span><span class="summary-count">${stats.business}</span></div></div>
            <div class="summary-card s-outside"><div class="summary-icon"><i class="bi bi-geo-alt"></i></div><div class="summary-info"><span class="summary-label">Outside</span><span class="summary-count">${stats.outside}</span></div></div>
        `;
        $summary.html(summaryHtml);

        let html = '';
        let travelHtml = '';
        let businessHtml = '';

        if (isTVMode) {
            html += '<div class="status-grid">';
            employees.forEach(emp => { 
                const s = emp.CurrentStatus;
                if (s === 'ON TRAVEL') {
                    travelHtml += `<div class="mini-card"><img src="${emp.ProfilePicture || 'https://ui-avatars.com/api/?name='+encodeURIComponent(emp.FullName)}" class="mini-avatar"> ${emp.FullName}</div>`;
                } else if (s === 'OFFICIAL BUSINESS') {
                    businessHtml += `<div class="mini-card"><img src="${emp.ProfilePicture || 'https://ui-avatars.com/api/?name='+encodeURIComponent(emp.FullName)}" class="mini-avatar"> ${emp.FullName}</div>`;
                }
                html += renderEmployeeCard(emp); 
            });
            html += '</div>';

            $('#travel-panel').html(travelHtml || 'No employees on travel');
            $('#business-panel').html(businessHtml || 'No employees on business');
        } else {
            for (const [deptName, deptEmployees] of Object.entries(groups)) {
                if (deptEmployees.length === 0) continue;
                html += `
                    <div class="dept-section">
                        <div class="dept-header">
                            <h2>${deptName}</h2>
                            <span class="dept-count">${deptEmployees.length} Employees</span>
                        </div>
                        <div class="status-grid">
                `;
                deptEmployees.forEach(emp => { html += renderEmployeeCard(emp); });
                html += `</div></div>`;
            }
        }

        // Only update DOM if HTML changed to prevent layout jumps/flicker
        const newHash = btoa(unescape(encodeURIComponent(html + travelHtml + businessHtml)));
        if ($dashboard.data('last-hash') !== newHash) {
            $dashboard.html(html);
            $dashboard.data('last-hash', newHash);
        }
    }

    function renderEmployeeCard(emp) {
        let statusText = emp.CurrentStatus;
        let statusIcon = "";
        let statusClass = emp.CurrentStatus.toLowerCase().replace(/\s+/g, '-');

        if (emp.CurrentStatus === 'IN') { statusIcon = "✅"; statusText = "IN"; }
        else if (emp.CurrentStatus === 'EARLY OUT') { statusIcon = "⚠️"; statusText = "OUT"; statusClass = 'outside'; }
        else if (emp.CurrentStatus === 'OUT') { statusIcon = "❌"; statusText = "OUT"; }
        else if (emp.CurrentStatus === 'OUTSIDE') { statusIcon = "📝"; statusText = "OUTSIDE"; }
        else if (emp.CurrentStatus === 'ON TRAVEL') { statusIcon = "✈️"; statusText = "ON TRAVEL"; statusClass = 'travel'; }
        else if (emp.CurrentStatus === 'ABSENT') { statusIcon = "⛔"; statusText = "ABSENT"; }
        else if (emp.CurrentStatus === 'OFFICIAL BUSINESS') { statusIcon = "🏢"; statusText = "BUSINESS"; statusClass = 'business'; }
        
        const badgeClass = `badge-${statusClass}`;
        const cardStatusClass = `status-${statusClass}`;
        
        let formattedTime = isTVMode ? 'No log' : 'No scans today';
        if (emp.LastLogTime) {
            const logDate = new Date(emp.LastLogTime);
            formattedTime = (isTVMode ? '' : 'Scan:') + logDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        const profilePic = emp.ProfilePicture ? emp.ProfilePicture : `https://ui-avatars.com/api/?name=${encodeURIComponent(emp.FullName)}&background=f1f5f9&color=64748b&size=200`;

        let todayIn = '<span class="record-time none">--:--</span>';
        let todayOut = '<span class="record-time none">--:--</span>';
        if (emp.TodayTimeIn) {
            const inDate = new Date(emp.TodayTimeIn);
            todayIn = `<span class="record-time">${inDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>`;
        }
        if (emp.TodayTimeOut) {
            const outDate = new Date(emp.TodayTimeOut);
            todayOut = `<span class="record-time">${outDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>`;
        }

        let scheduleHtml = '';
        if (emp.StatusStartTime && emp.StatusEndTime && emp.CurrentStatus !== 'IN' && emp.CurrentStatus !== 'OUT') {
            const options = { month: 'long', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true };
            scheduleHtml = `
                <div class="record-item" style="border-top: 1px solid rgba(255,255,255,0.1); margin-top: 5px; padding-top: 8px; flex-direction: column; align-items: flex-start; gap: 4px;">
                    <span class="record-label">Schedule Window</span>
                    <div style="display: flex; flex-direction: column; width: 100%; gap: 2px;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem;">
                            <span style="color: #64748b;">From:</span>
                            <span class="record-time" style="color: #f59e0b; font-size: 0.85rem;">${new Date(emp.StatusStartTime).toLocaleString('en-US', options)}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem;">
                            <span style="color: #64748b;">To:</span>
                            <span class="record-time" style="color: #ef4444; font-size: 0.85rem;">${new Date(emp.StatusEndTime).toLocaleString('en-US', options)}</span>
                        </div>
                    </div>
                </div>
            `;
        }

        return `
            <div class="emp-card ${cardStatusClass}" id="emp-${emp.EmployeeID}">
                <div class="profile-container">
                    <img src="${profilePic}" alt="${emp.FullName}" class="profile-pic" onload="this.classList.add('loaded')">
                </div>
                <div class="emp-info">
                    <h2>${emp.FullName}</h2>
                    <div class="dept">${isTVMode ? abbreviateDept(emp.Department) : emp.Department}</div>
                    <div class="pos">${emp.Position}</div>
                    <div class="status-badge ${badgeClass}">${statusIcon} ${statusText}</div>
                    <div class="last-seen">${formattedTime}</div>
                </div>
                <div class="time-records-popup">
                    <div class="record-item"><span class="record-label">Time In</span>${todayIn}</div>
                    <div class="record-item"><span class="record-label">Time Out</span>${todayOut}</div>
                    ${scheduleHtml}
                </div>
            </div>
        `;
    }
</script>
</body>
</html>
