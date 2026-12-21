# Bricks Builder + Mailrelay API v3 Integration

A professional integration for **Bricks Builder** and **Mailrelay v3**, enabling automated **RSS-to-Email campaigns** by syncing subscribers to specific groups.

## 🚀 Key Features
- **Smart Upsert**: Automatically detects if a subscriber exists and switches between `POST` (Create) and `PATCH` (Update) methods.
- **RSS Ready**: Easily assign subscribers to groups that trigger your Mailrelay RSS campaigns.
- **Micro-ID Handling**: No need to worry about the `form-field-` prefix; just copy the 6-character IDs from Bricks.
- **Custom Field Support**: Map any Bricks field to your Mailrelay custom fields.

---

## 🛠️ Installation Guide

### 1. Install the Core Engine
1. Create a new snippet in WordPress (e.g., `[MR] API Engine`).
2. Paste the contents of [bricks-mailrelay-engine.php](./bricks-mailrelay-engine.php).
3. Set it to run **Always** (Frontend recommended).

### 2. Connect a Form
1. Select your **Form** element in Bricks Builder.
2. Go to **Content > Actions** and add **Custom** to the active actions.
   > [!IMPORTANT]
   > You **must** select **"Custom"** in the Actions dropdown, otherwise Bricks will not trigger this integration.
3. Create a NEW snippet in WordPress (e.g., `[MR] Newsletter Form`).
4. Paste the contents of [bricks-mailrelay-form.php](./bricks-mailrelay-form.php).
5. Update the **CONFIGURATION** section with your details.

> [!TIP]
> **Multiple Forms?** You can connect as many forms as you like! Just create a new snippet for each form (using another copy of `bricks-mailrelay-form.php`) and update the `bricks_form_id` and configuration for each one.

---

## ⚙️ Configuration Example (Dummy Data)

Each form snippet can have its own configuration. Here is how it looks with example values:

```php
// 1. Mailrelay Credentials
$mr_api_key    = 'YOUR_API_KEY_HERE'; // Your X-AUTH-TOKEN
$mr_api_server = 'https://myaccount.ipzmarketing.com/api/v1';
$mr_group_ids  = [1, 5]; // Add to Group #1 and Group #5

// 2. Bricks IDs
$bricks_form_id  = 'cnnrcd'; // Copy from Bricks UI
$bricks_email_id = '025c03';

// 3. Mapping Standard Fields
$std_fields = [
    'name'      => 'mqvptp', // ID for Name field
    'sms_phone' => 'abc123', // ID for Phone field
    'city'      => 'xyz789',
];

// 4. Mapping Custom Fields (Mailrelay slug => Bricks ID)
$custom_fields_mapping = [
    'member_since' => 'dateid',
    'interest'     => 'sel_id',
];
```

---

### 3. (Optional) RSS Featured Images
If you are running an **RSS Campaign** and want featured images to appear automatically (even if your theme doesn't include them in the feed):
1. Create a NEW snippet (e.g., `[MR] RSS Featured Images`).
2. Paste the contents of [rss-feutured-image.php](./rss-feutured-image.php).
3. **Configuration**: You can control where the image appears:
   ```php
   $mr_rss_settings = [
       'inject_excerpt' => true,   // Show in Description/Summary
       'inject_content' => true,   // Show in Body
       'inject_title'   => true,   // The "Trick": Try to show inside Title (Experimental)
       'image_size'     => 'medium', // 'medium', 'full', or 'large'
   ];
   ```

---

## 📂 File Structure
- **[bricks-mailrelay-engine.php](./bricks-mailrelay-engine.php)**: The functional engine that talks to the Mailrelay API. (Install once).
- **[bricks-mailrelay-form.php](./bricks-mailrelay-form.php)**: The snippet where you map your Bricks Form to Mailrelay. (Create one per form).
- **[rss-feutured-image.php](./rss-feutured-image.php)**: Adds featured images to your RSS feed for emails.
- **`README.md`**: This documentation.

---
*Optimized for RSS campaigns and high-performance lead generation.*
