# MIST Featured Resource Block

This plugin was built as part of the Mirasee web developer assignment.  
It adds a **“Resources”** custom post type, an **Elementor widget** to display a featured resource, and a **background sync process** that imports resources from an external API into WordPress.

---

## 1. Features Overview

### Custom Post Type: Resources

- Post type: `mist_resource`
- Supports:
  - Title
  - Excerpt
  - Featured Image
- Custom meta field:
  - **Resource URL** (`_mist_resource_url`)
- Resource URL is editable via a meta box on the Resource edit screen and is:
  - Sanitized on save (`esc_url_raw`)
  - Escaped on output (`esc_url`)

---

### Elementor Widget: Featured Resource Block

Widget name in Elementor: **“Featured Resource Block”**  
Widget slug: `mist_featured_resource`

The widget allows a content editor to drop a single **featured Resource** onto any Elementor-powered page.

**Controls:**

1. **Select Resource**
   - Dropdown of published `mist_resource` posts (up to 50, ordered by title).
   - Required for the widget to render the full block.

2. **Layout Style**
   - `Card` – image + content block
   - `Minimal` – text-focused layout without image, styled as a compact highlight

3. **Button Text**
   - Customizable CTA label for the link button (e.g. “Learn more”).

4. **Gradient Background**
   - Switcher: on/off
   - Adds a gradient utility class that changes the background styling.

5. **Image Size**
   - `thumbnail`, `medium`, `large`, `full`
   - Passed directly to `get_the_post_thumbnail()` for the selected Resource.

**Frontend behavior:**

- Fetches the selected Resource:
  - Title
  - Excerpt (falls back to trimmed content if no excerpt exists)
  - Featured image (if available)
  - Resource URL from post meta
- Renders a responsive block with:
  - Optional image (in `card` layout)
  - Title
  - Excerpt
  - Button linking to the Resource URL (opens in a new tab, `rel="noopener noreferrer"`)

Basic styling is included inline (for the purposes of the assignment) to demonstrate visual structure:

- Rounded borders, spacing, and button styles for the **card** layout
- Simpler, left-border style for the **minimal** layout
- A gradient modifier class when the **Gradient Background** toggle is enabled

---

### Settings Page: Resource Sync

A settings page is added under:

> **Settings → Resource Sync**

This page uses the WordPress Settings API and provides:

1. **API Key**
   - Stored as option: `mist_frb_api_key`
   - Sanitized with `sanitize_text_field`
   - Currently optional for the provided mock API, but wired into the request headers so it can be used with real authenticated endpoints.

2. **Enable Sync**
   - Stored as option: `mist_frb_enable_sync`
   - Sanitized into a boolean
   - Controls whether the background sync runs.

When **Enable Sync** is turned off, the sync job exits early and does not affect anything.

---

### Background Sync: Cron + API + Transients

The sync process is implemented in `MIST_FRB_Sync`:

- Custom cron interval:
  - `mist_frb_15min` → 15-minute schedule registered via `cron_schedules`
- Cron hook:
  - Event name: `mist_frb_sync_event`
  - On plugin activation, an event is scheduled using a core interval (`hourly`) so scheduling always succeeds, regardless of custom intervals.
- API endpoint:
  - Defined as a class constant `API_ENDPOINT`
  - For the assignment, this is set to the provided mock URL
- Caching:
  - Raw API response is cached in a transient (`mist_frb_api_cache`) for **5 minutes**
  - Reduces external calls and keeps the sync efficient
- Error handling:
  - Uses `wp_remote_get()` and checks:
    - `is_wp_error()`
    - HTTP response code (expects `200`)
  - Invalid or unexpected responses are handled gracefully:
    - No impact on frontend
    - Errors are logged via `error_log` for debugging (no notices shown to users/Admins)

**Sync logic:**

1. Check if **Enable Sync** is turned on in settings.
2. Fetch data from the API (or from transient if cached).
3. For each item in the decoded JSON:
   - Extract:
     - `title`
     - `url`
     - Optional `excerpt`
     - Optional `id` (external identifier)
   - Find matching Resource post by:
     - External ID meta (`_mist_resource_external_id`), or
     - Exact title match, as a fallback
   - Insert or update a `mist_resource` post accordingly.
   - Save:
     - `_mist_resource_url` (the link used by the Elementor widget)
     - `_mist_resource_external_id` (for future matching)
     - `_mist_resource_raw` (JSON-encoded copy of the original item for inspection)

The code is written defensively: if the API is down, returns an empty body, or the JSON shape is not as expected, the sync simply does nothing and exits without breaking the site.

---

## 2. Installation & Setup

1. **Copy the plugin**
   - Place the `mist-featured-resource-block` directory inside:
     - `wp-content/plugins/`

2. **Activate the plugin**
   - Go to **Plugins → Installed Plugins**
   - Activate **“MIST Featured Resource Block”**

3. **Create Resources**
   - Go to **Resources → Add New**
   - Fill in:
     - Title
     - Excerpt
     - Featured Image
     - **Resource URL** in the meta box

4. **Configure Sync (optional / assignment-specific)**
   - Go to **Settings → Resource Sync**
   - Enter an API key (if required by the endpoint; optional for the provided mock)
   - Check **Enable Sync**
   - Save changes

5. **Use the Elementor widget**
   - Edit a page with **Elementor**
   - Search for **“Featured Resource Block”**
   - Drag the widget into the layout
   - In the widget settings:
     - Select a Resource
     - Choose layout style
     - Set button text, gradient background, and image size
   - Save and preview the page

---

## 3. Development Notes & Debugging

### Cron & Sync

- On plugin activation:
  - An event `mist_frb_sync_event` is scheduled using the `hourly` interval.
- At runtime:
  - A custom 15-minute schedule (`mist_frb_15min`) is registered, and can be used to adjust the interval if needed.
- For local development:
  - Tools like **WP Crontrol** can be used to:
    - Inspect the scheduled event
    - Run `mist_frb_sync_event` manually
  - A small debug hook (`?mist_sync_debug=1`) can be used in dev environments to run the sync on demand and print basic diagnostic information (API data count, status, etc.).  
    - This is kept clearly separated and can be removed or disabled for production.

### API Behavior

- When the provided mock endpoint returns a non-200 response (e.g. 404) or an unexpected JSON shape:
  - The sync safely returns an empty array.
  - No Resources are imported or modified.
  - The site continues to function without errors.
- The plugin’s behavior is intentionally **graceful under failure**: external API issues never break the WordPress admin or frontend.

---

## 4. Limitations (by design for the assignment)

- No UI is provided to:
  - Manually trigger sync from the admin interface.
  - View sync logs within the dashboard.
- The sync is **one-way**:
  - It creates/updates Resources based on the external data.
  - It does not handle deletion of Resources that disappear from the API.
- Image handling:
  - The sync does not download/attach remote images.
  - Featured images must be set manually on Resources (or extended later).

---

## 5. Possible Improvements with More Time

If this were extended beyond the assignment, the following enhancements would be natural next steps:

1. **Manual Sync Button**
   - Add a “Sync Now” button to the Resource Sync settings page.
   - Show the timestamp and status of the last successful sync.

2. **Better Status & Logging UI**
   - Store and display last sync result (success/fail + message) in the admin.
   - Offer a lightweight log view for non-technical users.

3. **Image Import**
   - If the API provided image URLs, download those and set them as featured images automatically.

4. **More Flexible Widget Styling**
   - Expose colors, typography, spacing, and icon options via Elementor controls.
   - Move CSS into a dedicated stylesheet instead of inline `<style>`.

5. **Internationalization**
   - Extract strings fully and provide a `.pot` file.
   - Ensure everything is ready for translation.

6. **Unit & Integration Tests**
   - Add tests around:
     - Sync logic (given JSON → expected Resources)
     - Cron scheduling behavior
     - Settings validation

---

## 6. Summary

This plugin demonstrates:

- Thoughtful handling of WordPress concepts:
  - Custom post type
  - Meta fields
  - Settings API
  - Cron events
  - Safe remote requests and transients
- Integration with Elementor:
  - Custom widget with multiple layouts and content controls
- Robust behavior around an external API:
  - Sync logic that is resilient to failures and avoids exposing issues to end users

It is designed to be small, focused, and easy to extend for real-world project needs.
