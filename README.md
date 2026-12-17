# Мегдана (MEGDANA) – уебсайт

Статичен сайт (HTML/CSS/JS, без build стъпка) за Мегдана – creative content for local businesses.

- На живо: https://megdana.rstoyanov.com
- Хостинг: Hostline.bg (cPanel), поддомейн на rstoyanov.com, папка `megdana.rstoyanov.com` (извън `public_html`)

## Палитра (само тези цветове)
| Роля | HEX |
| --- | --- |
| Основен | `#540a42` |
| Фон | `#fff2f5` |
| Акцент | `#a8b89a` |
| Акцент (калдъръм) | `#c76b4a` |
| Втори фон | `#f3e8d5` |

## Публикуване
- Промените се качват в папката на поддомейна в cPanel (файловете са плоско, без подпапки).
- При промяна на `style.css` или `script.js` смени `?v=` в `index.html`.
- Формата праща имейли през `send.php` (PHP `mail()`).
