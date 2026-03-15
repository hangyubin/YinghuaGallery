<?php
/**
 * 映画集 - 优雅的两级目录瀑布流相册
 * 
 * @package YinghuaGallery
 * @author ZDSR
 * @version 1.0.0
 * @link https://github.com/zzd/photo-page-for-typecho
 */

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

class YinghuaGallery_Plugin implements Typecho_Plugin_Interface
{
    /**
     * 激活插件
     */
    public static function activate()
    {
        // 注册API路由
        Helper::addRoute('yinghua_gallery_api', '/yinghua-api', 'YinghuaGallery_Action', 'api');
        
        // 注册文章内容过滤，支持短代码
        Typecho_Plugin::factory('Widget_Abstract_Contents')->contentEx = array('YinghuaGallery_Plugin', 'parseContent');
        
        return _t('映画集插件已激活，请进行配置。模板文件 gallery.php 请手动复制到你的主题目录');
    }
    
    /**
     * 禁用插件
     */
    public static function deactivate()
    {
        Helper::removeRoute('yinghua_gallery_api');
    }
    
    /**
     * 插件配置面板
     */
    public static function config(Typecho_Widget_Helper_Form $form)
    {
        // 图片存储目录
        $scanDir = new Typecho_Widget_Helper_Form_Element_Text(
            'scanDir',
            null,
            '/usr/uploads/album/',
            _t('图片存储目录'),
            _t('例如：/usr/uploads/album/ (必须以/开头)')
        );
        $form->addInput($scanDir);
        
        // 每页显示数量
        $perPage = new Typecho_Widget_Helper_Form_Element_Text(
            'perPage',
            null,
            '30',
            _t('每页图片数量'),
            _t('建议20-50')
        );
        $form->addInput($perPage);
        
        // 主题色
        $themeColor = new Typecho_Widget_Helper_Form_Element_Select(
            'themeColor',
            array(
                'default' => '默认蓝 (#007bff)',
                'green' => '清新绿 (#28a745)',
                'purple' => '优雅紫 (#6f42c1)',
                'orange' => '温暖橙 (#fd7e14)',
                'red' => '热情红 (#dc3545)'
            ),
            'default',
            _t('主题色'),
            _t('选择相册的主色调')
        );
        $form->addInput($themeColor);
        
        // 使用说明
        $desc = new Typecho_Widget_Helper_Layout();
        $desc->html('<div style="background:#f8f9fa; padding:15px; margin-top:20px; border-radius:5px;">
            <h4>📖 使用说明</h4>
            <p><strong>方法一（独立页面）：</strong></p>
            <p>1. 将插件目录下的 <code>gallery.php</code> 复制到你的主题目录：<code>/usr/themes/你的主题/gallery.php</code></p>
            <p>2. 创建新页面，在"高级选项"中选择模板"映画集"</p>
            <p><strong>方法二（文章内嵌）：</strong></p>
            <p>在文章或页面中插入短代码：<code>&lt;!--YinghuaGallery--&gt;</code></p>
            <p><strong>📁 目录结构要求：</strong></p>
            <pre>/usr/uploads/album/
    ├── 旅行相册/
    │   ├── photo1.jpg
    │   └── photo2.jpg
    └── 生活记录/
        ├── img1.png
        └── img2.jpg</pre>
        </div>');
        $form->addItem($desc);
    }
    
    /**
     * 个人用户配置面板
     */
    public static function personalConfig(Typecho_Widget_Helper_Form $form){}
    
    /**
     * 解析文章内容，处理短代码
     */
    public static function parseContent($content, $widget, $lastResult)
    {
        $content = empty($lastResult) ? $content : $lastResult;
        
        if (strpos($content, '<!--YinghuaGallery-->') !== false) {
            $content = str_replace('<!--YinghuaGallery-->', self::output(), $content);
        }
        
        return $content;
    }
    
    /**
     * 输出相册HTML（用于短代码）
     */
    public static function output()
    {
        $options = Helper::options()->plugin('YinghuaGallery');
        $siteUrl = rtrim(Helper::options()->siteUrl, '/');
        $id = 'yg-' . uniqid();
        
        $html = '<div id="' . $id . '" style="min-height:300px;"></div>';
        $html .= '<script>
(function() {
    var container = document.getElementById("' . $id . '");
    if (!container) return;
    
    var style = document.createElement("style");
    style.innerHTML = `
        .yg-loading { text-align: center; padding: 50px; color: #666; }
        .yg-error { text-align: center; padding: 50px; color: #dc3545; }
        .yg-folders { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px,1fr)); gap: 20px; padding: 20px; }
        .yg-folder { background: #fff; border-radius: 8px; overflow: hidden; cursor: pointer; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .yg-folder:hover { transform: translateY(-4px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .yg-cover { width: 100%; aspect-ratio: 1; background: #f0f0f0; background-size: cover; background-position: center; }
        .yg-info { padding: 12px; text-align: center; }
        .yg-name { font-weight: 500; margin-bottom: 4px; }
        .yg-count { font-size: 12px; color: #999; }
    `;
    document.head.appendChild(style);
    
    container.innerHTML = \'<div class="yg-loading">加载中...</div>\';
    
    fetch("' . $siteUrl . '/yinghua-api?mode=folders")
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.error) {
                container.innerHTML = \'<div class="yg-error">\' + data.error + \'</div>\';
                return;
            }
            
            if (!data.folders || data.folders.length === 0) {
                container.innerHTML = \'<div class="yg-error">暂无文件夹</div>\';
                return;
            }
            
            var html = \'<div class="yg-folders">\';
            for (var i = 0; i < data.folders.length; i++) {
                var f = data.folders[i];
                html += \'<div class="yg-folder" data-folder="\' + f.name + \'">\';
                html += \'<div class="yg-cover" style="background-image:url(\' + f.cover.url + \')"></div>\';
                html += \'<div class="yg-info"><div class="yg-name">\' + f.name + \'</div>\';
                html += \'<div class="yg-count">\' + f.count + \'张</div></div></div>\';
            }
            html += \'</div>\';
            container.innerHTML = html;
            
            var folders = container.querySelectorAll(".yg-folder");
            for (var j = 0; j < folders.length; j++) {
                folders[j].addEventListener("click", function() {
                    var folder = this.getAttribute("data-folder");
                    window.location.href = "?mode=images&folder=" + encodeURIComponent(folder);
                });
            }
        })
        .catch(function(err) {
            container.innerHTML = \'<div class="yg-error">加载失败: \' + err.message + \'</div>\';
        });
})();
</script>';
        
        return $html;
    }
    
    /**
     * 获取插件配置
     */
    public static function getConfig()
    {
        $options = Helper::options()->plugin('YinghuaGallery');
        
        $config = array();
        $config['scanDir'] = isset($options->scanDir) ? $options->scanDir : '/usr/uploads/album/';
        $config['perPage'] = isset($options->perPage) ? intval($options->perPage) : 30;
        $config['themeColor'] = isset($options->themeColor) ? $options->themeColor : 'default';
        
        $colors = array(
            'default' => '#007bff',
            'green' => '#28a745',
            'purple' => '#6f42c1',
            'orange' => '#fd7e14',
            'red' => '#dc3545'
        );
        $config['themeColorValue'] = isset($colors[$config['themeColor']]) ? $colors[$config['themeColor']] : '#007bff';
        
        return $config;
    }
}
