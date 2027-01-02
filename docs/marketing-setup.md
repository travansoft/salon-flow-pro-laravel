# Marketing setup guide (operations team)

Everything here is free. **Never add a billing account** in Google Cloud. If a screen asks for a card or offers a paid trial, close it: nothing below needs one.

Set up the **live site only**. Leave the sandbox without real IDs, or its visits will mix with real ones.

Before you switch on Analytics or Clarity, make sure the updated Privacy Policy is published.

## 0. Your login
A full admin opens **Admin users > Add admin** and sets **Access** to **Operations**. Sign in to the platform panel and open **Marketing**.

Each box on that page has its own **Edit** button and **Switched on** tick. Nothing is used while a box is off.

## 1. Google Analytics 4
1. Go to https://analytics.google.com and sign in with the company Google account.
2. **Admin > Create > Property**. Time zone: India. Currency: INR.
3. Choose **Web**, enter `https://salon.trava.co.in`, and create the stream.
4. Copy the **Measurement ID** (starts with `G-`).
5. **Admin > Property details**: copy the **Property ID** (numbers).
6. In Marketing, edit **Google Analytics**, paste both, switch on, save.
7. Optional: **Admin > Custom definitions** lets you see the event details `position`, `plan`, `billing`, `method` and `mode` in Analytics reports.

## 2. Microsoft Clarity
1. Go to https://clarity.microsoft.com, sign in and create a project for the site.
2. **Settings > Overview**: copy the **Project ID**.
3. **Settings > Data Export > Generate new API token**: copy it. It is shown once.
4. In Marketing, edit **Microsoft Clarity**, paste both, switch on, save.

Clarity only gives the last day of totals and allows 10 requests a day. A day when the sync did not run cannot be filled in later.

## 3. Google service account (lets the site read the numbers)
1. Go to https://console.cloud.google.com and create a project, for example `trava-salon-marketing`.
2. **APIs & Services > Library**. Enable these three: **Google Analytics Data API**, **Google Search Console API**, **Google Sheets API**.
3. **IAM & Admin > Service Accounts > Create service account**. Give it a name. No roles are needed.
4. Open it, then **Keys > Add key > Create new key > JSON**. A file downloads. Treat it like a password.
5. In Marketing, edit **Results sheet**, upload the file and save. Then delete the downloaded copy.
6. The Marketing page now shows the **Service account email**. You will share with this address below.

If Google says key creation is disabled by an organisation policy, ask your Google Workspace administrator to allow it for this project.

## 4. Share access with the service account
- **Analytics:** Admin > Property access management > **+** > paste the email > role **Viewer**.
- **Sheet:** create a blank Google Sheet > **Share** > paste the email > **Editor**. Copy the long ID between `/d/` and `/edit`, and save it as **Google Sheet ID**.
- **Search Console:** see the next section.

## 5. Google Search Console
1. Go to https://search.google.com/search-console and choose **Add property > URL prefix**, with `https://salon.trava.co.in/`.
2. Choose **HTML tag** and copy only the text inside `content="..."`.
3. In Marketing, edit **Search Console**: paste it as **Verification code**, put `https://salon.trava.co.in/` as **Property name**, switch on, save.
4. Back in Search Console, press **Verify**.
5. **Settings > Users and permissions > Add user**: paste the service account email, permission **Restricted**.
6. **Sitemaps**: submit `sitemap.xml`.

Search numbers arrive two to three days late.

## 6. The remaining boxes
| Box | What to enter |
|---|---|
| Website | Public site URL `https://salon.trava.co.in`, WhatsApp number with country code (`91...`), a short message, Play Store link |
| Consent banner | Leave the text empty to use the standard wording. **It must be switched on**, or Analytics and Clarity never load |
| Results sheet | Sheet ID, and a sync time (India time, 06:00 if unchanged) |
| Link visit count | Switch on to count how often each campaign link is opened. The totals are under **Marketing > Posts** and in the sheet's Posts tab |
| Test salons | Tick every salon made for testing |

## 7. Check it works
1. Press **Test connection** under Analytics, Search Console, Clarity and Results sheet.
2. Press **Sync now**, wait a minute and refresh. **Last sync** lists each source.
3. Open the sheet. It has the tabs Traffic, Events, Search, Clarity, Signups, Posts and Status.

| Message | What to do |
|---|---|
| Google answered 403 | The service account email has not been given access, or that API is not enabled |
| Google answered 404 | Check the Sheet ID or Property ID |
| Clarity refused the token | Generate a new token and use **Replace** |
| Sync never runs by itself | Ask the server team to confirm the Laravel scheduler is running |
