# WP Ongoing Replace Text

**Version:** 1.0  
**Author:** WordPress Ongoing  
**License:** GPL2  
**Requires WordPress:** 5.0 or higher  
**Tested up to:** 6.7  
**Minimum PHP:** 7.4  

---

## 📝 Description

**WP Ongoing Replace Text** is an admin plugin that allows you to **find and permanently replace text** across your entire WordPress site, including:

- Posts  
- Pages  
- Custom Post Types (CPTs)  
- Custom fields (including ACF)  

Each replacement is saved in a detailed **log entry**, which can be **reverted individually** at any time to restore the original text.

Perfect for administrators or developers who need to update product names, URLs, or any text in bulk without running SQL queries directly.

---

## ⚙️ Main Features

- 🔍 **Find and replace** text in post content, pages, and custom fields.  
- 💾 **Change logging** with timestamp, type, and affected element.  
- ↩️ **Revert changes** easily with one click.  
- 🧠 Compatible with **ACF (Advanced Custom Fields)**.  
- 🔐 Changes are **permanent in the database**, not just visual.  
- 🧩 Works with any **public Custom Post Type**.  

---

## 🧭 How to Use

1. In the WordPress admin panel, go to  
   **Tools → Replace Text**.
2. Click **“Add New”**.
3. Enter the text to **find** and the text to **replace it with**.
4. Check **“Case Sensitive”** if you want it to match case exactly.
5. Save and apply the changes.

The plugin will go through all posts, pages, and CPTs, apply the replacement, and log all changes made.

---

## 🔄 How to Revert a Change

1. Go to the plugin’s main page and scroll down to the log table.  
2. Find the replacement entry you want to revert.  
3. Click **“Revert”**.  
4. The text will be restored to its original state before the replacement.

Each revert action updates the database immediately.

---

## 📦 Installation

1. Download or clone this repository into:  
`/wp-content/plugins/`

2. Activate the plugin from the WordPress admin panel:  
**Plugins → WP Ongoing Replace Text → Activate**
3. Start using it from the new **Replace Text** menu in the sidebar.

---

## 🧰 Technical Notes

- All replacements are performed using `wp_update_post()` and `update_post_meta()`.  
- A persistent log is stored in the option:  
`wp_ongoing_replace_log`  
- Configured replacements are stored in:  
`wp_ongoing_replace_items`  
- Compatible with **multisite** installations (can be activated per site).  

---

## ⚠️ Recommendations 
- Not recommended for environments with more than 10,000 posts without pagination or queue processing.  
- Replacements are permanent; use the revert option or restore from a backup if needed.

---

## 📜 License

This plugin is licensed under the **GNU General Public License v2.0 (GPL2)**.  
You may use, modify, and distribute it freely under the terms of this license.

---

## 🧩 Credits

Developed by **WordPress Ongoing**  
With contributions from the WordPress developer community.
