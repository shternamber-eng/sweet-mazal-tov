Chalavita — child theme of Sweet Mazal Tov Catering
====================================================

What this is
-------------------------------------------------
A WordPress child theme. It adds the Chalavita catering menu, admin, and
event-request system as an add-on layer — it does not modify a single file
in the sweet-mazaltov-wp-theme (parent) folder. WordPress loads this
theme's header.php in place of the parent's (to add one nav link) and
falls back to every other parent file (footer.php, styles.css, etc.)
automatically.

IMPORTANT — I could not test this against a live WordPress install
-------------------------------------------------
There is no WordPress database, wp-config.php, or PHP runtime available in
this environment — only theme source files on disk. Everything below was
written carefully and reviewed by hand, but has not been executed inside
real WordPress. Please verify on a staging site before relying on it in
production, and tell me about any error so I can fix it.

1. Installation
-------------------------------------------------
- Make sure the PARENT theme (sweet-mazaltov-wp-theme) is already
  installed as its own theme folder in wp-content/themes/ (or uploaded as
  its own zip) — do not activate it.
- Copy this "chalavita-child" folder into wp-content/themes/ as well, as
  a sibling of the parent theme folder.
- wp-admin > Appearance > Themes > activate "Chalavita".
- Activating it seeds the starter menu automatically (29 dishes across 6
  categories) the first time. If it doesn't appear, go to
  Chalavita > Menu Items and click "Import Starter Menu" (safe to click
  more than once — it skips dishes that already exist by title).

2. Create the page
-------------------------------------------------
Pages > Add New. Title can be anything; set the slug ("permalink") to
exactly:

  chalavita

The page's own content is ignored — page-chalavita.php supplies all the
markup, the same convention the parent theme already uses for menu.php,
about.php, etc. The page will be live at /chalavita/.

3. Editing the menu (no code required)
-------------------------------------------------
wp-admin > Chalavita:
  - Menu Items      — every dish. Add New Dish to create one.
  - Categories      — the 6 starter categories; add more or reorder them
                       with the "Display Order" field on each category.
  - Catering Requests — every submitted quote request, with a Status
                       dropdown (New/Contacted/Quoted/Confirmed/Closed)
                       that saves instantly.

On a dish: upload a Featured Image, write a name and short description,
pick a Category, then in the "Chalavita Pricing & Details" box add one
price row per size (e.g. 9x13 / Full Pan, or M / L / XL) — the first row
is shown as the dish's starting price everywhere on the site. Check
"Pickup Only" to show that badge (Cheese Lasagna already has it from the
starter import). To temporarily hide a dish, set it to Draft in the
Publish box instead of deleting it — no PHP or JS involved anywhere in
this workflow.

4. Contact / notification email
-------------------------------------------------
Quote request emails go via wp_mail() to whatever address is already
configured in Appearance > Customize > "Chalavita Site Info" > Contact
email (same setting the rest of the site already uses), or to
CHALAVITA_OWNER_NOTIFY_EMAIL if that's defined in wp-config.php. Nothing
is hardcoded — see chalavita_notify_email() in functions.php.

5. Desserts by Rivka Cakes
-------------------------------------------------
The "See More Desserts" link on that category points to
https://rivkacakes.com/ — the real, live Rivka Cakes site (confirmed from
its own source: canonical URL, phone number, and Philadelphia address all
match). Change CHALAVITA_DESSERTS_URL in functions.php if that should be
a different page.

6. What's still a placeholder
-------------------------------------------------
Every one of the 29 starter dishes has no photo yet — cards show a plain
"Photo coming soon" panel instead of a stock/Unsplash image. Uploading a
Featured Image on a dish is the only step needed to replace it.
