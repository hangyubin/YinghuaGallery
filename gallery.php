<?php
/**
 * 映画集 - 优雅的两级目录瀑布流相册
 * 
 * @package custom
 */

// 获取插件配置
$pluginConfig = [];
if (class_exists('YinghuaGallery_Plugin')) {
    $pluginConfig = YinghuaGallery_Plugin::getConfig();
}

// 默认配置
$defaultConfig = [
    'scanDir' => '/usr/uploads/album/',
    'perPage' => 30,
    'themeColorValue' => '#007bff'
];

// 合并配置
$config = [
    'scanDir' => isset($pluginConfig['scanDir']) ? $pluginConfig['scanDir'] : $defaultConfig['scanDir'],
    'perPage' => isset($pluginConfig['perPage']) ? intval($pluginConfig['perPage']) : $defaultConfig['perPage'],
    'themeColor' => isset($pluginConfig['themeColorValue']) ? $pluginConfig['themeColorValue'] : $defaultConfig['themeColorValue']
];

$siteUrl = rtrim(Helper::options()->siteUrl, '/');

// 获取当前模式
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'folders';
$currentFolder = isset($_GET['folder']) ? $_GET['folder'] : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$page = max(1, $page);
$perPage = $config['perPage'];

// 判断是否为API请求
$isApi = isset($_GET['api']) && $_GET['api'] == '1';

// 根目录
$baseDir = rtrim($config['scanDir'], '/') . '/';
$basePath = __TYPECHO_ROOT_DIR__ . $baseDir;

// ===== 扫描文件夹函数 =====
function scanFolders($dir) {
    $folders = [];
    if (!is_dir($dir)) return $folders;
    
    try {
        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item == '.' || $item == '..') continue;
            
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $images = scanImagesInFolder($path, 1);
                if (!empty($images)) {
                    $folders[] = [
                        'name' => $item,
                        'cover' => $images[0]
                    ];
                }
            }
        }
    } catch (Exception $e) {}
    
    usort($folders, function($a, $b) {
        return strcmp($a['name'], $b['name']);
    });
    
    return $folders;
}

function scanImagesInFolder($dir, $limit = 0) {
    global $siteUrl;
    $images = [];
    if (!is_dir($dir)) return $images;
    
    try {
        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item == '.' || $item == '..') continue;
            $path = $dir . '/' . $item;
            if (is_file($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'])) {
                    $relativePath = str_replace(__TYPECHO_ROOT_DIR__, '', $path);
                    if (strpos($relativePath, '/') !== 0) {
                        $relativePath = '/' . $relativePath;
                    }
                    
                    $imageInfo = @getimagesize($path);
                    
                    $images[] = [
                        'url' => $siteUrl . $relativePath,
                        'width' => $imageInfo ? $imageInfo[0] : 400,
                        'height' => $imageInfo ? $imageInfo[1] : 300
                    ];
                    
                    if ($limit > 0 && count($images) >= $limit) break;
                }
            }
        }
    } catch (Exception $e) {}
    
    return $images;
}

function scanAllImagesInFolder($dir, &$files = []) {
    if (!is_dir($dir)) return $files;
    
    try {
        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item == '.' || $item == '..') continue;
            $path = $dir . '/' . $item;
            
            if (is_dir($path)) {
                scanAllImagesInFolder($path, $files);
            } else {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'])) {
                    $files[] = $path;
                }
            }
        }
    } catch (Exception $e) {}
    
    return $files;
}

// ===== 获取数据 =====
$folders = [];
$galleryData = [];
$error = null;
$totalPages = 0;
$currentFolderTotal = 0;

if (!is_dir($basePath)) {
    $error = "目录不存在: " . $baseDir;
} else {
    if ($mode === 'folders') {
        $folders = scanFolders($basePath);
    } else {
        if (empty($currentFolder)) {
            $error = "未指定文件夹";
        } else {
            $folderPath = $basePath . $currentFolder;
            if (!is_dir($folderPath)) {
                $error = "文件夹不存在: " . $currentFolder;
            } else {
                $allFiles = [];
                scanAllImagesInFolder($folderPath, $allFiles);
                
                // 按修改时间倒序排列
                usort($allFiles, function($a, $b) {
                    return filemtime($b) - filemtime($a);
                });
                
                $currentFolderTotal = count($allFiles);
                $totalPages = ceil($currentFolderTotal / $perPage);
                
                $offset = ($page - 1) * $perPage;
                $pageFiles = array_slice($allFiles, $offset, $perPage);
                
                foreach($pageFiles as $file) {
                    $relativePath = str_replace(__TYPECHO_ROOT_DIR__, '', $file);
                    if (strpos($relativePath, '/') !== 0) {
                        $relativePath = '/' . $relativePath;
                    }
                    
                    $imageInfo = @getimagesize($file);
                    
                    $galleryData[] = [
                        'id' => md5($file),
                        'url' => $siteUrl . $relativePath,
                        'width' => $imageInfo ? $imageInfo[0] : 400,
                        'height' => $imageInfo ? $imageInfo[1] : 300
                    ];
                }
            }
        }
    }
}

// API请求
if ($isApi) {
    header('Content-Type: application/json');
    if ($mode === 'folders') {
        echo json_encode([
            'mode' => 'folders',
            'folders' => $folders,
            'error' => $error
        ]);
    } else {
        echo json_encode([
            'mode' => 'images',
            'items' => $galleryData,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalFiles' => $currentFolderTotal,
            'hasMore' => $page < $totalPages,
            'error' => $error
        ]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>映画集 - <?php $this->title() ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #f5f5f7;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "PingFang SC", "Microsoft YaHei", sans-serif;
            color: #1d1d1f;
        }
        
        /* 头部 */
        .gallery-header {
            position: sticky;
            top: 0;
            width: 100%;
            padding: 16px 30px;
            background: rgba(255,255,255,0.8);
            backdrop-filter: blur(20px) saturate(180%);
            -webkit-backdrop-filter: blur(20px) saturate(180%);
            z-index: 100;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .gallery-header .title {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .gallery-header .title .logo {
            font-size: 20px;
            font-weight: 600;
            background: linear-gradient(135deg, <?php echo $config['themeColor']; ?>, #5856d6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: 1px;
        }
        
        .gallery-header .title .separator {
            color: #86868b;
            font-weight: 300;
        }
        
        .gallery-header .title a {
            color: #1d1d1f;
            text-decoration: none;
            transition: color 0.2s;
            font-weight: 400;
        }
        
        .gallery-header .title a:hover {
            color: <?php echo $config['themeColor']; ?>;
        }
        
        .gallery-header .title .back-link {
            display: <?php echo $mode === 'images' ? 'inline-flex' : 'none'; ?>;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(0,0,0,0.03);
            color: <?php echo $config['themeColor']; ?>;
            cursor: pointer;
            font-size: 18px;
            line-height: 1;
            transition: all 0.2s;
            margin-right: 4px;
            text-decoration: none;
        }
        
        .gallery-header .title .back-link:hover {
            background: <?php echo $config['themeColor']; ?>;
            color: white;
            transform: scale(1.1);
        }
        
        .gallery-header .title .current-folder {
            color: <?php echo $config['themeColor']; ?>;
            font-weight: 500;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .gallery-header .title .current-folder::before {
            content: "›";
            margin: 0 8px;
            color: #86868b;
            font-weight: 400;
        }
        
        .gallery-header .copyright {
            color: #86868b;
            font-size: 13px;
            font-weight: 400;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .gallery-header .copyright a {
            color: #515154;
            text-decoration: none;
            transition: color 0.2s;
        }
        
        .gallery-header .copyright a:hover {
            color: <?php echo $config['themeColor']; ?>;
        }
        
        /* 特效指示器 */
        .effect-indicator {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(255,255,255,0.9);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: #1d1d1f;
            font-size: 12px;
            padding: 6px 16px;
            border-radius: 30px;
            z-index: 50;
            pointer-events: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.05);
            animation: indicatorPulse 2s infinite;
        }
        
        @keyframes indicatorPulse {
            0% { opacity: 0.8; }
            50% { opacity: 1; }
            100% { opacity: 0.8; }
        }
        
        .effect-indicator::before {
            content: "✨ ";
            opacity: 0.7;
        }
        
        /* 快捷键提示 */
        .modal-shortcuts {
            position: absolute;
            bottom: 10px;
            right: 10px;
            color: rgba(255,255,255,0.6);
            font-size: 12px;
            z-index: 30;
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 4px 12px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        /* 文件夹网格 - 显示封面和名称 */
        .folder-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            max-width: 1600px;
            margin: 40px auto;
            padding: 0 30px;
        }
        
        .folder-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.2, 0, 0, 1);
            box-shadow: 0 4px 12px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.03);
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.5s ease forwards;
        }
        
        .folder-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 40px rgba(0,0,0,0.08);
            border-color: <?php echo $config['themeColor']; ?>30;
        }
        
        .folder-cover {
            width: 100%;
            aspect-ratio: 1;
            background-size: cover;
            background-position: center;
            transition: transform 0.6s cubic-bezier(0.2, 0, 0, 1);
        }
        
        .folder-card:hover .folder-cover {
            transform: scale(1.08);
        }
        
        .folder-name {
            padding: 12px;
            text-align: center;
            font-size: 14px;
            font-weight: 500;
            color: #1d1d1f;
            border-top: 1px solid rgba(0,0,0,0.03);
            background: white;
            word-break: break-all;
        }
        
        /* 瀑布流容器 - 纯图片，无文字 */
        .gallery-container {
            max-width: 1600px;
            margin: 30px auto 20px;
            padding: 0 30px;
        }
        
        /* 瀑布流布局 */
        .waterfall {
            column-count: 5;
            column-gap: 20px;
            width: 100%;
        }
        
        @media (max-width: 1400px) {
            .waterfall { column-count: 4; }
        }
        
        @media (max-width: 1100px) {
            .waterfall { column-count: 3; }
        }
        
        @media (max-width: 700px) {
            .waterfall { column-count: 2; column-gap: 15px; }
            .gallery-header { padding: 12px 15px; flex-direction: column; gap: 8px; }
            .folder-grid { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 15px; padding: 0 15px; }
        }
        
        @media (max-width: 400px) {
            .waterfall { column-count: 1; }
            .folder-grid { grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px; padding: 0 10px; }
        }
        
        /* 瀑布流卡片 - 只有图片，没有标题 */
        .waterfall-item {
            break-inside: avoid;
            margin-bottom: 20px;
            background: white;
            border-radius: 16px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.2, 0, 0, 1);
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.5s ease forwards;
            box-shadow: 0 4px 12px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.03);
        }
        
        @keyframes fadeInUp {
            to { opacity: 1; transform: translateY(0); }
        }
        
        .waterfall-item:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 30px rgba(0,0,0,0.08);
            border-color: <?php echo $config['themeColor']; ?>30;
        }
        
        .waterfall-item img {
            width: 100%;
            height: auto;
            display: block;
            transition: transform 0.6s cubic-bezier(0.2, 0, 0, 1);
        }
        
        .waterfall-item:hover img {
            transform: scale(1.03);
        }
        
        /* 加载占位 */
        .loading-placeholder {
            background: linear-gradient(90deg, #f0f0f2 25%, #f8f8fa 50%, #f0f0f2 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
            min-height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #86868b;
            font-size: 14px;
        }
        
        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        
        /* 无限加载触发器 */
        .infinite-trigger {
            width: 100%;
            padding: 30px 0 50px;
            text-align: center;
            color: #86868b;
            font-size: 14px;
            clear: both;
        }
        
        .infinite-trigger .spinner {
            display: inline-block;
            width: 30px;
            height: 30px;
            border: 2px solid rgba(0,0,0,0.05);
            border-top-color: <?php echo $config['themeColor']; ?>;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-right: 10px;
            vertical-align: middle;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .infinite-trigger .end-message::before {
            content: "🌸 ";
            opacity: 0.5;
        }
        
        .infinite-trigger .end-message::after {
            content: " 已到达映画集终点";
        }
        
        /* 空状态 */
        .empty-state, .error-state {
            text-align: center;
            padding: 100px 20px;
        }
        .empty-state { color: #86868b; }
        .error-state { color: #dc3545; }
        .empty-state .emoji-icon, .error-state .emoji-icon {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        /* ===== 模态框 - 无文字，只有图片 ===== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 2000;
        }
        
        .modal.active { display: block; }
        
        .modal-backdrop {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.7);
            backdrop-filter: blur(30px) saturate(180%);
            -webkit-backdrop-filter: blur(30px) saturate(180%);
        }
        
        .modal-bg-image {
            position: absolute;
            top: -10%;
            left: -10%;
            width: 120%;
            height: 120%;
            background-size: cover;
            background-position: center;
            filter: blur(30px) brightness(1.1);
            opacity: 0;
            transition: opacity 0.5s ease;
            z-index: 1;
        }
        
        .modal.active .modal-bg-image { opacity: 0.5; }
        
        .modal-light {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 50% 50%, rgba(255,255,255,0.3) 0%, transparent 70%);
            pointer-events: none;
            z-index: 2;
            animation: lightPulse 8s infinite alternate;
        }
        
        @keyframes lightPulse {
            0% { opacity: 0.2; transform: scale(1); }
            100% { opacity: 0.4; transform: scale(1.1); }
        }
        
        .modal-particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 3;
            pointer-events: none;
        }
        
        .particle {
            position: absolute;
            width: 2px;
            height: 2px;
            background: <?php echo $config['themeColor']; ?>40;
            border-radius: 50%;
            animation: particleFloat 15s linear infinite;
        }
        
        @keyframes particleFloat {
            0% {
                transform: translateY(100vh) scale(0);
                opacity: 0;
            }
            50% { opacity: 0.3; }
            100% {
                transform: translateY(-100vh) scale(1);
                opacity: 0;
            }
        }
        
        .modal-container {
            position: relative;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
        }
        
        .modal-image-wrapper {
            position: relative;
            z-index: 11;
            border-radius: 24px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.15);
            background: white;
            padding: 4px;
        }
        
        .modal-image {
            max-width: 85vw;
            max-height: 80vh;
            object-fit: contain;
            border-radius: 20px;
            display: block;
            transition: all 0.4s cubic-bezier(0.2, 0.9, 0.3, 1);
        }
        
        /* 按钮 */
        .modal-btn {
            position: absolute;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(255,255,255,0.9);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(0,0,0,0.05);
            color: #1d1d1f;
            font-size: 24px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            z-index: 30;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .modal-btn:hover {
            background: <?php echo $config['themeColor']; ?>;
            color: white;
            transform: scale(1.1);
            border-color: <?php echo $config['themeColor']; ?>;
            box-shadow: 0 8px 20px <?php echo $config['themeColor']; ?>40;
        }
        
        .modal-btn.close {
            top: 20px;
            right: 20px;
        }
        .modal-btn.close::after { content: "✕"; }
        
        .modal-btn.prev {
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
        }
        .modal-btn.prev::after { content: "←"; }
        
        .modal-btn.next {
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
        }
        .modal-btn.next::after { content: "→"; }
        
        .modal-btn.prev:hover { transform: translateY(-50%) scale(1.1); }
        .modal-btn.next:hover { transform: translateY(-50%) scale(1.1); }
        
        .modal-counter {
            position: absolute;
            top: 20px;
            left: 20px;
            color: #1d1d1f;
            font-size: 13px;
            background: rgba(255,255,255,0.9);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 6px 16px;
            border-radius: 30px;
            border: 1px solid rgba(0,0,0,0.05);
            z-index: 30;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
        }
        
        .modal-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 2px;
            background: <?php echo $config['themeColor']; ?>;
            z-index: 40;
            transition: width 0.3s ease;
        }
        
        /* ===== 20种切换特效 ===== */
        
        /* 1. 淡入淡出 */
        .effect-fade .modal-image { transition: opacity 0.4s ease; }
        .effect-fade .modal-image.prev-change,
        .effect-fade .modal-image.next-change { opacity: 0; }
        
        /* 2. 左右滑动 */
        .effect-slide .modal-image { transition: transform 0.4s ease, opacity 0.4s ease; }
        .effect-slide .modal-image.prev-change { transform: translateX(-50px); opacity: 0; }
        .effect-slide .modal-image.next-change { transform: translateX(50px); opacity: 0; }
        
        /* 3. 上下滑动 */
        .effect-slide-up .modal-image { transition: transform 0.4s ease, opacity 0.4s ease; }
        .effect-slide-up .modal-image.prev-change { transform: translateY(50px); opacity: 0; }
        .effect-slide-up .modal-image.next-change { transform: translateY(-50px); opacity: 0; }
        
        /* 4. 缩放 */
        .effect-zoom .modal-image { transition: transform 0.4s ease, opacity 0.4s ease; }
        .effect-zoom .modal-image.prev-change,
        .effect-zoom .modal-image.next-change { transform: scale(0.5); opacity: 0; }
        
        /* 5. 放大淡出 */
        .effect-zoom-out .modal-image { transition: transform 0.4s ease, opacity 0.4s ease; }
        .effect-zoom-out .modal-image.prev-change,
        .effect-zoom-out .modal-image.next-change { transform: scale(1.5); opacity: 0; }
        
        /* 6. 旋转 */
        .effect-rotate .modal-image { transition: transform 0.5s ease, opacity 0.4s ease; }
        .effect-rotate .modal-image.prev-change { transform: rotate(-15deg) scale(0.7); opacity: 0; }
        .effect-rotate .modal-image.next-change { transform: rotate(15deg) scale(0.7); opacity: 0; }
        
        /* 7. 旋转+缩放 */
        .effect-rotate-zoom .modal-image { transition: transform 0.5s ease, opacity 0.4s ease; }
        .effect-rotate-zoom .modal-image.prev-change { transform: rotate(-30deg) scale(0.5); opacity: 0; }
        .effect-rotate-zoom .modal-image.next-change { transform: rotate(30deg) scale(0.5); opacity: 0; }
        
        /* 8. 3D水平翻转 */
        .effect-flip .modal-image { transition: transform 0.6s ease, opacity 0.4s ease; transform-style: preserve-3d; }
        .effect-flip .modal-image.prev-change { transform: perspective(1000px) rotateY(45deg) scale(0.8); opacity: 0; }
        .effect-flip .modal-image.next-change { transform: perspective(1000px) rotateY(-45deg) scale(0.8); opacity: 0; }
        
        /* 9. 3D垂直翻转 */
        .effect-flip-x .modal-image { transition: transform 0.6s ease, opacity 0.4s ease; transform-style: preserve-3d; }
        .effect-flip-x .modal-image.prev-change { transform: perspective(1000px) rotateX(45deg) scale(0.8); opacity: 0; }
        .effect-flip-x .modal-image.next-change { transform: perspective(1000px) rotateX(-45deg) scale(0.8); opacity: 0; }
        
        /* 10. 模糊 */
        .effect-blur .modal-image { transition: filter 0.4s ease, opacity 0.4s ease; }
        .effect-blur .modal-image.prev-change,
        .effect-blur .modal-image.next-change { filter: blur(20px); opacity: 0; }
        
        /* 11. 模糊+缩放 */
        .effect-blur-zoom .modal-image { transition: filter 0.4s ease, transform 0.4s ease, opacity 0.4s ease; }
        .effect-blur-zoom .modal-image.prev-change,
        .effect-blur-zoom .modal-image.next-change { filter: blur(10px); transform: scale(1.1); opacity: 0; }
        
        /* 12. 闪烁 */
        .effect-flash .modal-image { transition: opacity 0.2s ease, filter 0.2s ease; }
        .effect-flash .modal-image.prev-change,
        .effect-flash .modal-image.next-change { opacity: 0; filter: brightness(2); }
        
        /* 13. 对角线滑动 */
        .effect-diagonal .modal-image { transition: transform 0.4s ease, opacity 0.4s ease; }
        .effect-diagonal .modal-image.prev-change { transform: translate(-50px, 50px); opacity: 0; }
        .effect-diagonal .modal-image.next-change { transform: translate(50px, -50px); opacity: 0; }
        
        /* 14. 螺旋 */
        .effect-spiral .modal-image { transition: transform 0.5s ease, opacity 0.4s ease; }
        .effect-spiral .modal-image.prev-change { transform: rotate(180deg) scale(0.3); opacity: 0; }
        .effect-spiral .modal-image.next-change { transform: rotate(-180deg) scale(0.3); opacity: 0; }
        
        /* 15. 收缩 */
        .effect-shrink .modal-image { transition: transform 0.4s ease, opacity 0.4s ease; }
        .effect-shrink .modal-image.prev-change,
        .effect-shrink .modal-image.next-change { transform: scale(0.1); opacity: 0; }
        
        /* 16. 膨胀 */
        .effect-expand .modal-image { transition: transform 0.4s ease, opacity 0.4s ease; }
        .effect-expand .modal-image.prev-change,
        .effect-expand .modal-image.next-change { transform: scale(2); opacity: 0; }
        
        /* 17. 下落 */
        .effect-fall .modal-image { transition: transform 0.5s ease, opacity 0.4s ease; }
        .effect-fall .modal-image.prev-change { transform: translateY(100px) rotate(20deg); opacity: 0; }
        .effect-fall .modal-image.next-change { transform: translateY(-100px) rotate(-20deg); opacity: 0; }
        
        /* 18. 翻页 */
        .effect-page .modal-image { transition: transform 0.5s ease, opacity 0.4s ease; transform-origin: left; }
        .effect-page .modal-image.prev-change { transform: perspective(800px) rotateY(-90deg); opacity: 0; }
        .effect-page .modal-image.next-change { transform: perspective(800px) rotateY(90deg); opacity: 0; }
        
        /* 19. 立方体 */
        .effect-cube .modal-image { transition: transform 0.5s ease, opacity 0.4s ease; }
        .effect-cube .modal-image.prev-change { transform: perspective(800px) rotateX(-90deg) translateZ(-100px); opacity: 0; }
        .effect-cube .modal-image.next-change { transform: perspective(800px) rotateX(90deg) translateZ(-100px); opacity: 0; }
        
        /* 20. 波纹 */
        .effect-ripple .modal-image { transition: clip-path 0.5s ease, opacity 0.4s ease; clip-path: circle(150% at 50% 50%); }
        .effect-ripple .modal-image.prev-change { clip-path: circle(30% at 50% 50%); opacity: 0; }
        .effect-ripple .modal-image.next-change { clip-path: circle(30% at 50% 50%); opacity: 0; }
        
        /* 动画延迟 */
        <?php for($i = 1; $i <= 30; $i++): ?>
        .folder-card:nth-child(<?php echo $i; ?>),
        .waterfall-item:nth-child(<?php echo $i; ?>) {
            animation-delay: <?php echo $i * 0.03; ?>s;
        }
        <?php endfor; ?>
    </style>
</head>
<body>
    <div class="effect-indicator" id="effectIndicator">淡入淡出</div>
    
    <header class="gallery-header">
        <div class="title">
            <?php if ($mode === 'images'): ?>
                <a href="?" class="back-link" title="返回文件夹列表">←</a>
            <?php endif; ?>
            <span class="logo">映画集</span>
            <span class="separator">/</span>
            <a href="<?php $this->options->siteUrl(); ?>"><?php $this->options->title(); ?></a>
            <?php if ($mode === 'images' && !empty($currentFolder)): ?>
                <span class="current-folder" title="<?php echo htmlspecialchars($currentFolder); ?>"><?php echo htmlspecialchars($currentFolder); ?></span>
            <?php endif; ?>
        </div>
        <div class="copyright">
            <span>© <?php echo date("Y"); ?></span>
            <a href="https://github.com/zzd/photo-page-for-typecho" target="_blank">映画集</a>
            <span>|</span>
            <a href="https://html5up.net" target="_blank">HTML5UP</a>
        </div>
    </header>
    
    <?php if ($mode === 'folders'): ?>
        <!-- 文件夹列表模式 - 显示封面和名称 -->
        <div class="folder-grid" id="folderGrid">
            <?php if ($error): ?>
                <div class="error-state" style="grid-column: 1/-1;">
                    <div class="emoji-icon">⚠️</div>
                    <h3>出错了</h3>
                    <p><?php echo htmlspecialchars($error); ?></p>
                    <p style="font-size:12px; margin-top:10px;">请在插件设置中配置正确的图片目录路径</p>
                </div>
            <?php elseif (empty($folders)): ?>
                <div class="empty-state" style="grid-column: 1/-1;">
                    <div class="emoji-icon">📁</div>
                    <h3>暂无文件夹</h3>
                    <p>目录: <?php echo htmlspecialchars($baseDir); ?></p>
                    <p style="font-size:12px; margin-top:10px;">请在该目录下创建包含图片的子文件夹</p>
                </div>
            <?php else: ?>
                <?php foreach($folders as $index => $folder): ?>
                <div class="folder-card" data-folder="<?php echo htmlspecialchars($folder['name']); ?>">
                    <div class="folder-cover" style="background-image: url(<?php echo $folder['cover']['url']; ?>);"></div>
                    <div class="folder-name"><?php echo htmlspecialchars($folder['name']); ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- 图片浏览模式 - 纯瀑布流图片，无文字 -->
        <div class="gallery-container">
            <?php if ($error): ?>
                <div class="error-state">
                    <div class="emoji-icon">⚠️</div>
                    <h3>出错了</h3>
                    <p><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php elseif (empty($galleryData)): ?>
                <div class="empty-state">
                    <div class="emoji-icon">🖼️</div>
                    <h3>暂无图片</h3>
                    <p>文件夹: <?php echo htmlspecialchars($currentFolder); ?></p>
                </div>
            <?php else: ?>
                <div class="waterfall" id="waterfall">
                    <?php foreach($galleryData as $index => $item): ?>
                    <div class="waterfall-item" data-index="<?php echo $index; ?>" data-id="<?php echo $item['id']; ?>">
                        <img 
                            src="<?php echo $item['url']; ?>" 
                            loading="lazy"
                            onerror="this.parentElement.innerHTML='<div class=\'loading-placeholder\'>图片加载失败</div>';"
                        >
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="infinite-trigger" id="infiniteTrigger">
                    <?php if ($page < $totalPages): ?>
                        <div class="spinner"></div>
                        <span>加载更多...</span>
                    <?php else: ?>
                        <div class="end-message"></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <!-- 模态框 - 无文字，只有图片 -->
    <div class="modal" id="modal">
        <div class="modal-backdrop"></div>
        <div class="modal-bg-image" id="modalBgImage"></div>
        <div class="modal-light"></div>
        <div class="modal-particles" id="modalParticles"></div>
        
        <div class="modal-container">
            <button class="modal-btn close" id="modalClose" aria-label="关闭"></button>
            <button class="modal-btn prev" id="modalPrev" aria-label="上一张"></button>
            <button class="modal-btn next" id="modalNext" aria-label="下一张"></button>
            
            <div class="modal-image-wrapper">
                <img class="modal-image" id="modalImage" src="" alt="">
            </div>
            
            <div class="modal-counter" id="modalCounter">
                <span id="currentNum">1</span> / <span id="totalNum">0</span>
            </div>
            
            <div class="modal-progress" id="modalProgress"></div>
            <div class="modal-shortcuts">← → 切换 | ESC 关闭</div>
        </div>
    </div>
    
    <script>
    (function() {
        const CONFIG = {
            mode: '<?php echo $mode; ?>',
            currentFolder: '<?php echo $currentFolder; ?>',
            themeColor: '<?php echo $config['themeColor']; ?>',
            totalPages: <?php echo $totalPages; ?>,
            currentPage: <?php echo $page; ?>,
            hasMore: <?php echo ($page < $totalPages) ? 'true' : 'false'; ?>
        };
        
        let currentPage = CONFIG.currentPage;
        let isLoading = false;
        let hasMore = CONFIG.hasMore;
        let allImages = [];
        let currentIndex = 0;
        let isChanging = false;
        
        // 20种特效
        const effects = [
            'fade', 'slide', 'slide-up', 'zoom', 'zoom-out', 
            'rotate', 'rotate-zoom', 'flip', 'flip-x', 
            'blur', 'blur-zoom', 'flash', 'diagonal',
            'spiral', 'shrink', 'expand', 'fall', 'page',
            'cube', 'ripple'
        ];
        
        const effectNames = {
            'fade': '淡入淡出',
            'slide': '左右滑动',
            'slide-up': '上下滑动',
            'zoom': '缩放',
            'zoom-out': '放大淡出',
            'rotate': '旋转',
            'rotate-zoom': '旋转缩放',
            'flip': '3D水平翻转',
            'flip-x': '3D垂直翻转',
            'blur': '模糊',
            'blur-zoom': '模糊缩放',
            'flash': '闪烁',
            'diagonal': '对角线',
            'spiral': '螺旋',
            'shrink': '收缩',
            'expand': '膨胀',
            'fall': '下落',
            'page': '翻页',
            'cube': '立方体',
            'ripple': '波纹'
        };
        
        // DOM元素
        const folderGrid = document.getElementById('folderGrid');
        const waterfall = document.getElementById('waterfall');
        const trigger = document.getElementById('infiniteTrigger');
        const modal = document.getElementById('modal');
        const modalImage = document.getElementById('modalImage');
        const modalBgImage = document.getElementById('modalBgImage');
        const currentNum = document.getElementById('currentNum');
        const totalNum = document.getElementById('totalNum');
        const modalProgress = document.getElementById('modalProgress');
        const modalClose = document.getElementById('modalClose');
        const modalPrev = document.getElementById('modalPrev');
        const modalNext = document.getElementById('modalNext');
        const modalParticles = document.getElementById('modalParticles');
        const effectIndicator = document.getElementById('effectIndicator');
        
        // 工具函数
        function throttle(func, limit) {
            let inThrottle;
            return function() {
                const args = arguments;
                const context = this;
                if (!inThrottle) {
                    func.apply(context, args);
                    inThrottle = true;
                    setTimeout(() => inThrottle = false, limit);
                }
            };
        }
        
        function randomEffect() {
            return effects[Math.floor(Math.random() * effects.length)];
        }
        
        function applyEffect(effect) {
            modal.classList.remove(
                'effect-fade', 'effect-slide', 'effect-slide-up', 'effect-zoom', 'effect-zoom-out',
                'effect-rotate', 'effect-rotate-zoom', 'effect-flip', 'effect-flip-x',
                'effect-blur', 'effect-blur-zoom', 'effect-flash', 'effect-diagonal',
                'effect-spiral', 'effect-shrink', 'effect-expand', 'effect-fall', 'effect-page',
                'effect-cube', 'effect-ripple'
            );
            modal.classList.add('effect-' + effect);
            if (effectIndicator) {
                effectIndicator.textContent = effectNames[effect] || effect;
            }
        }
        
        function createParticles() {
            if (!modalParticles) return;
            modalParticles.innerHTML = '';
            for (let i = 0; i < 20; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.animationDelay = Math.random() * 10 + 's';
                particle.style.animationDuration = (10 + Math.random() * 15) + 's';
                modalParticles.appendChild(particle);
            }
        }
        
        // 文件夹模式
        if (CONFIG.mode === 'folders' && folderGrid) {
            document.querySelectorAll('.folder-card').forEach(card => {
                card.addEventListener('click', () => {
                    window.location.href = `?mode=images&folder=${encodeURIComponent(card.dataset.folder)}`;
                });
            });
        }
        
        // 图片模式
        if (CONFIG.mode === 'images' && waterfall) {
            document.querySelectorAll('.waterfall-item').forEach((item, index) => {
                const img = item.querySelector('img');
                allImages.push({
                    id: item.dataset.id,
                    url: img.src,
                    element: item
                });
                
                item.addEventListener('click', () => {
                    currentIndex = index;
                    openModal();
                });
            });
            
            createParticles();
            
            if (totalNum) {
                totalNum.textContent = allImages.length;
            }
        }
        
        // 无限加载
        async function loadMore() {
            if (isLoading || !hasMore || CONFIG.mode !== 'images') return;
            
            isLoading = true;
            if (trigger) {
                trigger.innerHTML = '<div class="spinner"></div><span>加载更多...</span>';
            }
            
            const nextPage = currentPage + 1;
            
            try {
                const response = await fetch(`?api=1&mode=images&folder=${encodeURIComponent(CONFIG.currentFolder)}&page=${nextPage}`);
                const data = await response.json();
                
                if (data.items && data.items.length > 0) {
                    const fragment = document.createDocumentFragment();
                    data.items.forEach(item => {
                        const div = document.createElement('div');
                        div.className = 'waterfall-item';
                        div.dataset.id = item.id;
                        
                        div.innerHTML = `<img src="${item.url}" loading="lazy">`;
                        
                        allImages.push({
                            id: item.id,
                            url: item.url,
                            element: div
                        });
                        
                        div.addEventListener('click', () => {
                            currentIndex = allImages.length - 1;
                            openModal();
                        });
                        
                        fragment.appendChild(div);
                    });
                    
                    waterfall.appendChild(fragment);
                    currentPage = nextPage;
                    hasMore = data.hasMore;
                    
                    if (totalNum) {
                        totalNum.textContent = allImages.length;
                    }
                    
                    if (trigger) {
                        if (hasMore) {
                            trigger.innerHTML = '<div class="spinner"></div><span>加载更多...</span>';
                        } else {
                            trigger.innerHTML = '<div class="end-message"></div>';
                        }
                    }
                } else {
                    hasMore = false;
                    if (trigger) {
                        trigger.innerHTML = '<div class="end-message"></div>';
                    }
                }
            } catch (error) {
                console.error('加载失败:', error);
                if (trigger) {
                    trigger.innerHTML = '<span style="color:#dc3545;">加载失败，点击重试</span>';
                    trigger.addEventListener('click', loadMore, { once: true });
                }
            } finally {
                isLoading = false;
            }
        }
        
        // 无限滚动
        if (trigger && CONFIG.mode === 'images') {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting && hasMore && !isLoading) {
                        loadMore();
                    }
                });
            }, { threshold: 0.1, rootMargin: '200px' });
            
            observer.observe(trigger);
        }
        
        // 模态框
        function openModal() {
            if (allImages.length === 0) return;
            
            applyEffect(randomEffect());
            modalImage.src = allImages[currentIndex].url;
            modalBgImage.style.backgroundImage = `url('${allImages[currentIndex].url}')`;
            
            if (currentNum) currentNum.textContent = currentIndex + 1;
            if (totalNum) totalNum.textContent = allImages.length;
            
            const progress = ((currentIndex + 1) / allImages.length) * 100;
            if (modalProgress) modalProgress.style.width = progress + '%';
            
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            modalImage.classList.remove('prev-change', 'next-change');
        }
        
        function closeModal() {
            modal.classList.remove('active');
            document.body.style.overflow = '';
            modalImage.classList.remove('prev-change', 'next-change');
            isChanging = false;
        }
        
        function prevImage() {
            if (isChanging || allImages.length === 0) return;
            
            isChanging = true;
            applyEffect(randomEffect());
            currentIndex = (currentIndex - 1 + allImages.length) % allImages.length;
            
            modalImage.classList.add('prev-change');
            
            setTimeout(() => {
                modalImage.src = allImages[currentIndex].url;
                modalBgImage.style.backgroundImage = `url('${allImages[currentIndex].url}')`;
                if (currentNum) currentNum.textContent = currentIndex + 1;
                
                const progress = ((currentIndex + 1) / allImages.length) * 100;
                if (modalProgress) modalProgress.style.width = progress + '%';
                
                setTimeout(() => {
                    modalImage.classList.remove('prev-change');
                    isChanging = false;
                }, 50);
            }, 200);
        }
        
        function nextImage() {
            if (isChanging || allImages.length === 0) return;
            
            isChanging = true;
            applyEffect(randomEffect());
            currentIndex = (currentIndex + 1) % allImages.length;
            
            modalImage.classList.add('next-change');
            
            setTimeout(() => {
                modalImage.src = allImages[currentIndex].url;
                modalBgImage.style.backgroundImage = `url('${allImages[currentIndex].url}')`;
                if (currentNum) currentNum.textContent = currentIndex + 1;
                
                const progress = ((currentIndex + 1) / allImages.length) * 100;
                if (modalProgress) modalProgress.style.width = progress + '%';
                
                setTimeout(() => {
                    modalImage.classList.remove('next-change');
                    isChanging = false;
                }, 50);
            }, 200);
        }
        
        const throttledNext = throttle(nextImage, 300);
        const throttledPrev = throttle(prevImage, 300);
        
        // 事件监听
        if (modalClose) modalClose.addEventListener('click', closeModal);
        if (modalPrev) modalPrev.addEventListener('click', throttledPrev);
        if (modalNext) modalNext.addEventListener('click', throttledNext);
        
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
        }
        
        document.addEventListener('keydown', (e) => {
            if (!modal.classList.contains('active')) return;
            
            if (e.key === 'Escape') {
                closeModal();
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                throttledPrev();
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                throttledNext();
            }
        });
        
        let touchStartX = 0;
        if (modal) {
            modal.addEventListener('touchstart', (e) => {
                touchStartX = e.touches[0].clientX;
            }, { passive: true });
            
            modal.addEventListener('touchend', (e) => {
                if (!modal.classList.contains('active') || isChanging) return;
                
                const diff = touchStartX - e.changedTouches[0].clientX;
                if (Math.abs(diff) > 50) {
                    if (diff > 0) {
                        throttledNext();
                    } else {
                        throttledPrev();
                    }
                }
            }, { passive: true });
        }
    })();
    </script>
</body>
</html>
