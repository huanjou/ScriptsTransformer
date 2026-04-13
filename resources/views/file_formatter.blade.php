<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Трансформация скриптов</title>
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <style>
        :root {
            --bg: #0F172A;
            --card-bg: #1E293B;
            --text-main: #F8FAFC;
            --text-muted: #94A3B8;
            --primary: #4F46E5;
            --primary-hover: #4338CA;
            --success: #10B981;
            --border: #334155;
        }

        body {
            background-color: var(--bg);
            color: var(--text-main);
            font-family: 'Inter', -apple-system, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }

        /* Навигационная панель */
        .navbar {
            width: 100%;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-sizing: border-box;
        }

        .nav-logo {
            font-weight: 800;
            font-size: 1.2rem;
            color: var(--text-main);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .user-name {
            color: var(--text-main);
            font-weight: 600;
        }

        .nav-link {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.9rem;
            transition: 0.2s;
            font-weight: 500;
        }

        .nav-link:hover {
            color: var(--primary);
        }

        .container {
            padding: 2rem;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            box-sizing: border-box;
        }

        h1 {
            margin-bottom: 2rem;
            font-weight: 700;
            font-size: 2rem;
        }

        .layout {
            display: flex;
            gap: 2rem;
            width: 100%;
            max-width: 1000px;
            align-items: stretch;
            flex-wrap: wrap;
        }

        .panel {
            background: var(--card-bg);
            border: 2px solid var(--border);
            border-radius: 1rem;
            padding: 2rem;
            flex: 1;
            min-width: 300px;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        .panel-header {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .upload-area {
            border: 2px dashed #475569;
            border-radius: 0.75rem;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            position: relative;
            transition: 0.2s;
            margin-bottom: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .upload-area.dragover {
            border-color: var(--primary);
            background: rgba(79, 70, 229, 0.1);
        }

        .upload-area input {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
        }

        .file-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .file-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            border-radius: 0.5rem;
            font-size: 0.9rem;
        }

        .file-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .progress-bar-bg {
            height: 8px;
            background: #334155;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-bar-fill {
            height: 100%;
            width: 0%;
            background: var(--primary);
            transition: width 0.2s;
        }

        /* Кнопка */
        .btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            width: 100%;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            font-size: 1rem;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
        }

        .btn:hover:not(:disabled) {
            background: var(--primary-hover);
            transform: translateY(-1px);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .processed-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            overflow-y: auto;
            max-height: 400px;
            flex-grow: 1;
        }

        .processed-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(16, 185, 129, 0.05);
            border: 1px solid rgba(16, 185, 129, 0.2);
            padding: 1rem;
            border-radius: 0.5rem;
            transition: 0.2s;
        }

        .processed-item:hover {
            background: rgba(16, 185, 129, 0.1);
        }

        .processed-name {
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            word-break: break-all;
        }

        .status-icon.done {
            color: var(--success);
            font-size: 1.2rem;
        }

        .status-icon.spin {
            color: #F59E0B;
            font-size: 1.2rem;
            animation: spin 1s linear infinite;
        }

        .download-btn {
            background: rgba(255, 255, 255, 0.1);
            color: var(--success);
            text-decoration: none;
            padding: 0.4rem 0.8rem;
            border-radius: 0.3rem;
            font-size: 0.8rem;
            transition: 0.2s;
            border: 1px solid var(--success);
            white-space: nowrap;
        }

        .download-btn:hover {
            background: var(--success);
            color: white;
        }

        @keyframes spin {
            100% {
                transform: rotate(360deg);
            }
        }

        .arrow-center {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: var(--border);
        }

        @media (max-width: 800px) {
            .arrow-center {
                transform: rotate(90deg);
                margin: 1rem 0;
            }
        }

        #toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #DC2626;
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 500;
            transform: translateY(100px);
            opacity: 0;
            transition: 0.3s;
        }

        #toast.show {
            transform: translateY(0);
            opacity: 1;
        }
    </style>
</head>

<body>
    <nav class="navbar">
        <a href="/formatter" class="nav-logo">
            <span>ScriptsTransformer</span>
        </a>

        <div class="nav-actions">
            @auth
                <div class="user-info">
                    <span><span class="user-name">{{ Auth::user()->name }}</span></span>
                </div>
                
                <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" class="nav-link" style="background:none; border:none; cursor:pointer; font-family:inherit; display: flex; align-items: center; gap: 4px;">
                        <i class="ri-logout-box-r-line"></i>Log out
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="nav-link">Sign in</a>
                <a href="{{ route('register') }}" class="btn" style="width: auto; padding: 0.5rem 1rem; font-size: 0.9rem;">
                    Sign up
                </a>
            @endauth
        </div>
    </nav>

    <div class="container">
        <h1>Панель трансформации</h1>

    <div class="layout">
        <div class="panel" id="panelLeft">
            <div class="panel-header" id="uploadHeaderText">Загрузите необходимые файлы</div>

            <div class="upload-area" id="dropArea">
                <i class="ri-folder-upload-line"
                    style="font-size: 2.5rem; color: var(--primary); margin-bottom: 0.5rem;"></i>
                <span id="uploadText">Перетащите архивы сюда или нажмите</span>
                <input type="file" id="fileInput" name="files[]" accept=".zip" multiple required>
            </div>

            <div class="file-list" id="localFilesList">
            </div>

            <button type="button" class="btn" id="btnFormat" disabled>
                <i class="ri-play-line"></i> Форматировать
            </button>
        </div>

        <div class="arrow-center">
            <i class="ri-arrow-right-circle-line"></i>
        </div>

        <div class="panel" id="panelRight">
            <div class="panel-header"
                style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 1.5rem;">
                <span id="rightHeader">Готовые скрипты</span>
            </div>

            <div class="processed-list" id="processedFilesList">
                <div style="text-align:center; color: var(--border); font-size: 0.9rem; padding: 3rem;">
                    <i class="ri-history-line" style="font-size: 2rem; display: block; margin-bottom: 1rem;"></i>
                    Здесь появятся отформатированные архивы
                </div>
            </div>
        </div>
        </div>
    </div>

    <div id="toast"></div>

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script>
        const fileInput = document.getElementById('fileInput');
        const dropArea = document.getElementById('dropArea');
        const uploadText = document.getElementById('uploadText');
        const localFilesList = document.getElementById('localFilesList');
        const btnFormat = document.getElementById('btnFormat');
        const processedFilesList = document.getElementById('processedFilesList');
        const rightHeader = document.getElementById('rightHeader');

        let selectedFiles = [];

        function showToast(msg) {
            const toast = document.getElementById('toast');
            toast.textContent = msg;
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 4000);
        }

        // --- 1. Работа с Drag & Drop ---
        fileInput.addEventListener('change', handleFiles);
        dropArea.addEventListener('dragover', (e) => { e.preventDefault(); dropArea.classList.add('dragover'); });
        dropArea.addEventListener('dragleave', () => dropArea.classList.remove('dragover'));
        dropArea.addEventListener('drop', (e) => {
            e.preventDefault(); dropArea.classList.remove('dragover');
            if (btnFormat.disabled && btnFormat.innerHTML.includes('Загрузка')) return;
            fileInput.files = e.dataTransfer.files;
            handleFiles();
        });

        function handleFiles() {
            selectedFiles = Array.from(fileInput.files);
            // Простейшая проверка расширения фронтом
            selectedFiles = selectedFiles.filter(f => f.name.toLowerCase().endsWith('.zip'));

            renderLocalFiles();
            btnFormat.disabled = selectedFiles.length === 0;
            uploadText.textContent = selectedFiles.length > 0 ? `Выбрано ZIP-архивов: ${selectedFiles.length}` : 'Перетащите архивы сюда или нажмите';
            if (selectedFiles.length > 0) document.getElementById('uploadHeaderText').textContent = 'Готово к форматированию';
        }

        function renderLocalFiles() {
            localFilesList.innerHTML = '';
            selectedFiles.forEach((file, index) => {
                localFilesList.innerHTML += `
                    <div class="file-item" id="fileItem-${index}">
                        <div class="file-info">
                            <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 80%;">${file.name}</span>
                            <span id="percent-${index}" style="font-weight: 600; font-size:0.8rem; color:var(--primary);">0%</span>
                        </div>
                        <div class="progress-bar-bg">
                            <div class="progress-bar-fill" id="bar-${index}"></div>
                        </div>
                    </div>
                `;
            });
        }

        // 2. AJAX XHR (Отправка и Прогресс)
        btnFormat.addEventListener('click', () => {
            if (selectedFiles.length === 0) return;

            btnFormat.disabled = true;
            btnFormat.innerHTML = '<i class="ri-loader-4-line ri-spin"></i> Выполняется форматирование...';

            const formData = new FormData();
            selectedFiles.forEach(file => formData.append('files[]', file));

            const xhr = new XMLHttpRequest();
            xhr.open('POST', '/api/upload', true);
            xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
            xhr.setRequestHeader('Accept', 'application/json');

            xhr.upload.onprogress = function (event) {
                if (event.lengthComputable) {
                    const percentComplete = Math.round((event.loaded / event.total) * 100);
                    selectedFiles.forEach((f, i) => {
                        document.getElementById(`bar-${i}`).style.width = percentComplete + '%';
                        if (percentComplete === 100) {
                            document.getElementById(`bar-${i}`).style.background = 'var(--success)';
                        }
                        document.getElementById(`percent-${i}`).textContent = percentComplete + '%';
                    });
                }
            };

            xhr.onload = function () {
                if (xhr.status >= 200 && xhr.status < 300) {
                    selectedFiles = [];
                    fileInput.value = '';
                    handleFiles();
                    btnFormat.innerHTML = '<i class="ri-check-double-line"></i> Готово';
                    document.getElementById('uploadHeaderText').textContent = 'Загрузите необходимые файлы';

                    setTimeout(() => { btnFormat.innerHTML = '<i class="ri-play-line"></i> Форматировать'; }, 2000);

                    fetchProcessedFiles();
                } else {
                    let errorMessage = "Ошибка загрузки сервера";
                    try { const err = JSON.parse(xhr.responseText); errorMessage = err.message || errorMessage; } catch (e) { }
                    showToast(errorMessage);
                    btnFormat.disabled = false;
                    btnFormat.innerHTML = '<i class="ri-play-line"></i> Форматировать';
                }
            };

            xhr.onerror = function () {
                showToast("Сбой сети или сервер не отвечает.");
                btnFormat.disabled = false;
                btnFormat.innerHTML = '<i class="ri-play-line"></i> Форматировать';
            }

            xhr.send(formData);
        });

        // 3. AJAX Fetch (Поллинг БД каждую секунду)
        async function fetchProcessedFiles() {
            try {
                const res = await fetch('/api/projects');
                if (!res.ok) return;
                const projects = await res.json();
                const projectsData = projects.data || [];
                
                if (projectsData.length === 0) return;
                rightHeader.textContent = `Готовые скрипты (${projectsData.length})`;

                processedFilesList.innerHTML = '';
                const btnDownloadAll = document.getElementById('btnDownloadAll');
                if (btnDownloadAll) {
                    btnDownloadAll.style.display = 'block';
                }

                projectsData.forEach(project => {
                    const isDone = project.status === 'completed';
                    const icon = isDone ? '<i class="ri-check-line status-icon done"></i>' : '<i class="ri-loader-4-line status-icon spin"></i>';

                    const downloadHtml = isDone ? `<a href="/projects/${project.id}/download" class="download-btn"><i class="ri-download-cloud-2-line"></i> Скачать</a>` : '<span style="color:var(--text-muted); font-size:0.8rem;">В обработке...</span>';

                    processedFilesList.innerHTML += `
                        <div class="processed-item">
                            <div class="processed-name">
                                ${icon}
                                ${project.original_archive_name}
                            </div>
                            <div>
                                ${downloadHtml}
                            </div>
                        </div>
                    `;
                });
            } catch (e) {
                console.error("Fetch DB error", e);
            }
        }

        setInterval(fetchProcessedFiles, 2000);

        fetchProcessedFiles();
    </script>
</body>

</html>