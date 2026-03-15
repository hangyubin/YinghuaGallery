<?php
class YinghuaGallery_Action extends Typecho_Widget
{
    public function api()
    {
        $config = YinghuaGallery_Plugin::getConfig();
        
        $mode = $this->request->get('mode', 'folders');
        $folder = $this->request->get('folder', '');
        $page = intval($this->request->get('page', 1));
        $perPage = $config['perPage'];
        
        $baseDir = rtrim($config['scanDir'], '/') . '/';
        $basePath = __TYPECHO_ROOT_DIR__ . $baseDir;
        
        header('Content-Type: application/json');
        
        $result = array('mode' => $mode, 'error' => null);
        
        if (!is_dir($basePath)) {
            $result['error'] = '目录不存在: ' . $baseDir;
            echo json_encode($result);
            return;
        }
        
        if ($mode == 'folders') {
            $folders = array();
            $items = scandir($basePath);
            
            foreach ($items as $item) {
                if ($item == '.' || $item == '..') continue;
                
                $path = $basePath . $item;
                if (is_dir($path)) {
                    $images = $this->getImages($path, 1);
                    if (!empty($images)) {
                        $folders[] = array(
                            'name' => $item,
                            'cover' => $images[0],
                            'count' => $this->countImages($path)
                        );
                    }
                }
            }
            
            $result['folders'] = $folders;
            $result['totalFiles'] = count($folders);
        } else {
            if (empty($folder)) {
                $result['error'] = '未指定文件夹';
            } else {
                $folderPath = $basePath . $folder;
                if (!is_dir($folderPath)) {
                    $result['error'] = '文件夹不存在';
                } else {
                    $files = $this->getAllImages($folderPath);
                    
                    $totalFiles = count($files);
                    $totalPages = ceil($totalFiles / $perPage);
                    $offset = ($page - 1) * $perPage;
                    $pageFiles = array_slice($files, $offset, $perPage);
                    
                    $items = array();
                    $siteUrl = rtrim(Helper::options()->siteUrl, '/');
                    
                    foreach ($pageFiles as $file) {
                        $relativePath = str_replace(__TYPECHO_ROOT_DIR__, '', $file);
                        if (strpos($relativePath, '/') !== 0) {
                            $relativePath = '/' . $relativePath;
                        }
                        
                        $info = @getimagesize($file);
                        $filename = basename($file);
                        $title = pathinfo($filename, PATHINFO_FILENAME);
                        
                        $items[] = array(
                            'id' => md5($file),
                            'url' => $siteUrl . $relativePath,
                            'width' => $info ? $info[0] : 400,
                            'height' => $info ? $info[1] : 300,
                            'title' => $title
                        );
                    }
                    
                    $result['items'] = $items;
                    $result['currentPage'] = $page;
                    $result['totalPages'] = $totalPages;
                    $result['totalFiles'] = $totalFiles;
                    $result['hasMore'] = $page < $totalPages;
                }
            }
        }
        
        echo json_encode($result);
    }
    
    private function getImages($dir, $limit = 0)
    {
        $images = array();
        $siteUrl = rtrim(Helper::options()->siteUrl, '/');
        
        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item == '.' || $item == '..') continue;
            
            $path = $dir . '/' . $item;
            if (is_file($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
                    $relativePath = str_replace(__TYPECHO_ROOT_DIR__, '', $path);
                    if (strpos($relativePath, '/') !== 0) {
                        $relativePath = '/' . $relativePath;
                    }
                    
                    $info = @getimagesize($path);
                    
                    $images[] = array(
                        'url' => $siteUrl . $relativePath,
                        'width' => $info ? $info[0] : 400,
                        'height' => $info ? $info[1] : 300,
                        'title' => pathinfo($item, PATHINFO_FILENAME)
                    );
                    
                    if ($limit > 0 && count($images) >= $limit) break;
                }
            }
        }
        
        return $images;
    }
    
    private function countImages($dir)
    {
        $count = 0;
        $items = scandir($dir);
        
        foreach ($items as $item) {
            if ($item == '.' || $item == '..') continue;
            
            $path = $dir . '/' . $item;
            if (is_file($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
                    $count++;
                }
            }
        }
        
        return $count;
    }
    
    private function getAllImages($dir)
    {
        $files = array();
        
        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item == '.' || $item == '..') continue;
            
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $subFiles = $this->getAllImages($path);
                $files = array_merge($files, $subFiles);
            } else {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
                    $files[] = $path;
                }
            }
        }
        
        return $files;
    }
}
