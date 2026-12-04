# Hasthi Containers – PHP + MySQL website with admin panel

Every text, image, link, icon and setting on the site can be edited from the admin panel.

## Install (cPanel / Hostinger / any PHP 8+ host)

1. Upload **all files** in this folder to `public_html` (or a subfolder).
2. In your hosting panel → **MySQL Databases**, create a database and a user, and give the user all privileges.
3. Open `https://your-domain.com/install/` and enter the database details. Click **Install now**.
4. **Delete the `install` folder** from the server.
5. Log in at `https://your-domain.com/admin/`

**Default login:** username `admin`, password `admin123`. Change it right away in **My Account**.

*Alternative:* import `install/database.sql` in phpMyAdmin, then copy `includes/db-config.sample.php`
to `includes/db-config.php` and fill in your database details.

Local test: `php -S localhost:8000` and open http://localhost:8000/install/

## What you can edit in the admin panel

| Admin menu | What it controls |
|---|---|
| **Site Settings** | Site name, tagline, logo, footer logo, favicon, phone, WhatsApp number and message, email, enquiry email, address, opening hours, Google Map (paste the embed code), "Get directions" link, brand colours, footer texts, call-to-action band, header button |
| **Page Content** | Every heading, paragraph, button and image on Home, About, Services, Products, Our Work, Quote, Contact, FAQ and 404 pages, plus show/hide switches for each home page section |
| **Menu Links** | Header menu and footer links (add, edit, delete, reorder, optional icon, open in a new tab) |
| **Social Media** | Facebook, Instagram, YouTube, TikTok, WhatsApp, LinkedIn… with Font Awesome icons (built-in icon picker) |
| **Projects / Gallery (Our Work)** | Projects with many photos, uploaded videos and YouTube videos |
| **Work Categories** | Filter buttons on the Our Work page |
| **Services, Products, Stats, Strengths, Who We Serve, Steps, Benefits, Applications, FAQs** | Add / edit / delete / hide / drag to reorder |
| **Enquiries** | Messages from the Contact and Quote forms (also emailed to you). Reply on WhatsApp, delete, download CSV |
| **My Account** | Change your username and password, add more admin users |

Tip: in titles, wrap words in `**double stars**` to show them in the highlight colour.

## Animated home page

* **Full-screen slideshow:** add, remove and reorder the photos in **Admin → Home Slideshow**
  (wide photos, 1600px+). Each slide can have an optional caption.
* **Self-drawing container:** a shipping container draws itself in lines (frame → walls → window
  & door → colour and sizes) and redraws every few seconds.
* **Rotating words** ("Built for Offices / Cafés / Homes…"), a **moving keyword strip**, and a
  **build section** where the container builds itself as visitors scroll through the steps.
* Turn each part on or off and edit its text in **Admin → Page Content → Home Page**
  (Hero style: Animated or Classic, seconds per slide, rotating words, strip words…).
* Font: Apple's San Francisco on Apple devices, Inter (very similar) everywhere else.
* Visitors who turn on "reduce motion" in their phone/computer settings see everything without animation.

## Our Work: photos and videos

* **Add New Project** → enter a title. The category, location and description are **optional**.
* In **Add photos & videos**, select many photos and videos at once (or drag & drop them).
  They all upload together, with a progress bar. Large selections are split into several uploads
  automatically so they fit the server limit.
* Paste **YouTube links** (one per line) to show YouTube videos. Normal, `youtu.be` and Shorts links all work.
* After saving you can add captions, drag to reorder, choose the cover photo, and delete one item
  or tick several and delete them together.

### Video upload size
`.user.ini` and `.htaccess` ask PHP to allow uploads of up to 256 MB per file. Some hosts ignore these files.
The admin dashboard shows your server's real limit. If it is too small, raise `upload_max_filesize` and
`post_max_size` in your hosting panel (PHP settings). For long videos, YouTube links are the better choice.

## Files
```
index.php about.php services.php products.php product.php
projects.php (Our Work)  work.php (single project)  quote.php contact.php faq.php 404.php
admin/            admin panel
includes/         settings, database connection, header, footer
install/          installer + database.sql   ← delete after installing
uploads/          your uploaded images & videos (PHP is blocked from running here)
assets/           CSS, JS, images, Font Awesome 6 (bundled locally)
```

Security: passwords are hashed, all forms have CSRF protection, logins are rate-limited, uploads are
checked by their real file type, and scripts cannot run from the `uploads` folder.
