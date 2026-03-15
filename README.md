# 📸 映画集 - 优雅的两级目录瀑布流相册

![Version](https://img.shields.io/badge/version-1.0.0-blue)
![Typecho](https://img.shields.io/badge/Typecho-1.2+-green)
![License](https://img.shields.io/badge/license-MIT-orange)

## 🌟 项目简介

**映画集** 是一款为 Typecho 打造的精美两级目录瀑布流相册插件。它能够自动扫描服务器上的图片目录，以文件夹为单位创建相册，并以优雅的瀑布流形式展示图片。支持20种炫酷的切换特效，让您的图片展示更具艺术感。

> "映画集" 取"映像"+"画集"之意，寓意将美好的影像汇聚成集。

![预览图](https://via.placeholder.com/800x400?text=YinghuaGallery+Preview)

## ✨ 核心特性

### 📁 智能目录管理
- 自动扫描指定目录下的所有子文件夹
- 每个子文件夹自动成为一个相册
- 以文件夹内第一张图片作为封面
- 文件夹封面 + 名称展示，简洁直观

### 🎨 完美瀑布流
- 纯图片展示，没有任何文字干扰
- 响应式布局，适配手机、平板、电脑
- 无限滚动加载，浏览更流畅
- 图片懒加载，提升性能

### 🎭 20种炫酷切换特效
| 特效名称 | 说明 | 特效名称 | 说明 |
|---------|------|---------|------|
| 淡入淡出 | 经典渐变切换 | 左右滑动 | 水平方向滑动 |
| 上下滑动 | 垂直方向滑动 | 缩放 | 由小变大 |
| 放大淡出 | 放大后淡出 | 旋转 | 旋转入场 |
| 旋转缩放 | 旋转+缩放 | 3D水平翻转 | 立体翻转 |
| 3D垂直翻转 | 上下翻转 | 模糊 | 模糊渐变 |
| 模糊缩放 | 模糊+缩放 | 闪烁 | 高亮闪烁 |
| 对角线 | 对角线滑动 | 螺旋 | 旋转缩小 |
| 收缩 | 缩小消失 | 膨胀 | 放大消失 |
| 下落 | 坠落效果 | 翻页 | 书本翻页 |
| 立方体 | 3D立方体 | 波纹 | 水波扩散 |

### 🖼️ 沉浸式查看
- 点击图片进入大图模式
- 高斯模糊背景，突出主体
- 动态粒子效果，增加视觉趣味
- 键盘← →切换，ESC退出
- 触摸屏支持滑动切换
- 进度条显示浏览进度

### 🚀 性能优化
- 图片懒加载，按需加载
- 预加载相邻图片，切换更流畅
- 数据缓存，减少服务器压力
- 防止重复加载，节省带宽

## 📦 安装方法

### 方式一：手动安装

1. 下载插件压缩包并解压
2. 将 `YinghuaGallery` 文件夹上传至 `/usr/plugins/`
3. 将模板文件 `gallery.php` 复制到你的主题目录 `/usr/themes/你的主题/`
4. 在 Typecho 后台启用插件并进行配置

### 方式二：Git 安装

```bash
# 进入插件目录
cd /usr/plugins/

# 克隆仓库
git clone https://github.com/zzd/photo-page-for-typecho.git YinghuaGallery

# 复制模板文件到主题目录
cp YinghuaGallery/gallery.php /usr/themes/你的主题/
```

## ⚙️ 配置说明

### 插件设置

| 配置项 | 说明 | 默认值 |
|--------|------|--------|
| 图片存储目录 | 图片根目录路径（相对于网站根目录） | `/usr/uploads/album/` |
| 每页图片数量 | 瀑布流每页加载的图片数量 | 30 |
| 主题色 | 相册主色调 | 默认蓝 |

### 目录结构要求

```
/usr/uploads/album/          # 配置的根目录
├── 旅行相册/                 # 子文件夹1（自动成为相册）
│   ├── photo1.jpg
│   ├── photo2.jpg
│   └── ...
├── 生活记录/                 # 子文件夹2（自动成为相册）
│   ├── img1.png
│   ├── img2.jpg
│   └── ...
└── 美食探店/                 # 子文件夹3（自动成为相册）
    ├── food1.jpg
    ├── food2.jpg
    └── ...
```

## 📖 使用指南

### 创建独立页面

1. 在 Typecho 后台进入"管理" → "独立页面"
2. 点击"新增"
3. 填写页面标题（如"我的相册"）
4. 在右侧"高级选项"中选择模板 **"映画集"**
5. 发布页面

### 文章内嵌

在文章或页面中插入短代码：

```
<!--YinghuaGallery-->
```

即可在当前位置嵌入相册。

## ⌨️ 快捷键操作

| 按键 | 功能 |
|------|------|
| ← | 上一张图片 |
| → | 下一张图片 |
| ESC | 关闭大图预览 |

## 📱 响应式设计

- **大屏幕**（>1400px）：5列瀑布流
- **桌面**（1100-1400px）：4列瀑布流
- **平板**（700-1100px）：3列瀑布流
- **手机横屏**（400-700px）：2列瀑布流
- **手机竖屏**（<400px）：1列瀑布流

## 🛠️ 技术栈

- **前端**：原生HTML5/CSS3/JavaScript（无任何依赖）
- **特效**：CSS3过渡动画 + 3D变换
- **交互**：Intersection Observer（无限加载）、Touch事件（移动端）
- **后端**：Typecho插件机制、PHP文件扫描

## 📄 文件结构

```
YinghuaGallery/
├── Plugin.php              # 插件主文件
├── Action.php              # API动作处理
└── gallery.php             # 模板文件（需复制到主题目录）
```

## 🤝 贡献指南

欢迎提交 Issue 和 Pull Request 来改进这个项目！

1. Fork 本项目
2. 创建您的特性分支 (`git checkout -b feature/AmazingFeature`)
3. 提交您的改动 (`git commit -m 'Add some AmazingFeature'`)
4. 推送到分支 (`git push origin feature/AmazingFeature`)
5. 打开一个 Pull Request

## 📝 更新日志

### v1.0.0 (2024-03-15)
- 🎉 首次发布
- ✨ 实现两级目录相册功能
- 🎨 支持20种切换特效
- 📱 完美响应式设计
- 🚀 无限加载优化

## ⚠️ 注意事项

1. 确保图片目录有读取权限（755）
2. 图片格式支持：jpg、jpeg、png、gif、webp、bmp
3. 建议图片大小不超过2MB，以保证加载速度
4. 文件夹名称建议使用英文或数字，避免特殊字符

## 📞 联系方式

- 作者：ZDSR
- GitHub：[https://github.com/zzd/photo-page-for-typecho](https://github.com/zzd/photo-page-for-typecho)
- 问题反馈：[Issues](https://github.com/zzd/photo-page-for-typecho/issues)

## 📜 许可证

本项目采用 MIT 许可证 - 查看 [LICENSE](LICENSE) 文件了解详情

---

**如果觉得这个项目对你有帮助，欢迎给个 Star ⭐️ 支持一下！**

<p align="center">Made with ❤️ for Typecho</p>
```
