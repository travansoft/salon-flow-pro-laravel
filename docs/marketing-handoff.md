# Trava Salon: promotion handoff

You are taking over the promotion of **Trava Salon**. This document gives you the product, the tools already set up, what is still pending and the rules to follow. Status as of 1 January 2027.

## 1. The product
- **What it is:** salon management software with GST billing, appointments, clients, memberships, stock, staff, incentives, expenses and reports. It has a web admin and an Android app.
- **Who it is for:** salon and beauty studio owners in India.
- **Company:** TravanSoft Solutions, Thiruvananthapuram, Kerala (https://travansoft.com).
- **Support contact:** salon@trava.co.in, +91 96561 96174 (phone and WhatsApp).
- **Offer:** prepaid monthly or yearly plans, plus 18% GST, paid online. A free trial is offered (14 days unless changed). Take current prices and trial length from the pricing page, never from memory.

## 2. Website
| Page | Address |
|---|---|
| Home | https://salon.trava.co.in/ |
| Pricing | https://salon.trava.co.in/pricing |
| Start a trial | https://salon.trava.co.in/register |
| About | https://salon.trava.co.in/about |

The older address `salonflow.webapiservices.in` is being retired. Use only `salon.trava.co.in`.

**Release status:** the marketing features are live. The Marketing panel holds the site address and the Analytics, Clarity, Search Console and sheet IDs. Visitor tracking stays off until the consent banner is switched on.

## 3. Campaign links
Every link you publish needs campaign tags, or signups cannot be traced to it.

`https://salon.trava.co.in/?utm_source=SOURCE&utm_medium=MEDIUM&utm_campaign=CAMPAIGN&utm_content=CONTENT`

- Use lower case and hyphens, with 80 characters at most per value.
- `source`: where it is posted, such as `instagram`, `facebook`, `google-business`, `whatsapp`, `youtube`, `email`.
- `medium`: `social`, `paid-social`, `cpc`, `referral`, `email`, `offline`.
- `campaign`: one name per campaign, such as `new-year-2027`.
- `content`: which creative or placement, such as `reel-billing`.

The first source a visitor arrives with is saved on their salon account.

## 4. Tools and IDs
Google account that created these: `midhungirish@gmail.com`.

| Who else has access | Google tools | Clarity |
|---|---|---|
| Anoop | `anoopfv@gmail.com` | `anoopfv@travansoft.com` (Admin, invite pending) |
| Nishad | `nishadnp@gmail.com` | `nishad@travansoft.com` (Admin, invite pending) |

The Google addresses are Analytics Administrator, Search Console Owner, Editor on the results sheet and Owner on the Cloud project.

| Tool | Detail |
|---|---|
| Google Analytics 4 | Account "Trava Salon", property "Trava Salon Portal" (ID `572171418`), Measurement ID `G-MDS9J4MHDN` |
| Microsoft Clarity | Project "Trava Salon", ID `1022nggimpe` |
| Search Console | `https://salon.trava.co.in/`, verified; sitemap submitted |
| Results sheet | https://docs.google.com/spreadsheets/d/1yxTK1kE9hCGaH07puFTH90nEZgkUSdK7PnsyQhcmV7Y/edit |
| Google Cloud project | `trava-salon-marketing` (free APIs only) |
| Service account | `marketing-sync@trava-salon-marketing.iam.gserviceaccount.com` |
| Service account key | `C:\Gdrive Sync\Keys\trava-salon-marketing-7bba3de1a51b.json` (owner's computer, synced to Google Drive) |
| Settings panel | Platform admin panel > Marketing (after release) |

**Service account access so far:** Editor on the results sheet and Viewer on the Analytics property. Search Console rejected the address ("email not found") on 1 January; retry adding it as a Restricted user.

**Sheet sync:** switched on, daily at 06:00. The first run filled Traffic, Events, Clarity and Signups. Search fails until the service account is added to Search Console. Demo Salon is excluded as a test salon.

The key file is a password for the service account. Refer to it by its path; never paste its contents into a chat, document or repository.

## 5. What is measured
**Website events** (only for visitors who accept the cookie banner):

| Event | Meaning | Details sent |
|---|---|---|
| `trial_click` | Pressed a free trial button | position, plan |
| `buy_click` | Pressed Buy now | plan, billing |
| `contact_click` | Phone, email or WhatsApp | method |
| `sign_up` | Registered a salon | plan, mode, billing |
| `trial_verified` | Confirmed the email for a trial | plan |

**Results sheet tabs**, updated daily at 06:00 India time once configured: Traffic, Events, Search, Clarity, Signups (registered, verified, first bill made, paid) and Status.

Judge a campaign by **verified signups, first bill made and paid**, not by visits. Visit counts miss everyone who rejects the cookie banner, while the Signups tab counts every registration.

## 6. Still to do
1. **Do not promote yet:** on `salon.trava.co.in` the signup form still submits to the old address, so signups from the new address are likely to fail. The server team must pass the original host name through to the app. Then confirm the database migrations ran and test one trial signup from a campaign link.
2. Switch on the consent banner, after step 1. The updated Privacy Policy is live.
3. Retry adding the service account to Search Console.
4. Add the Play Store link.

## 7. Rules
- **Ask the owner before** spending money, adding a billing account or payment method, publishing or sending anything publicly, or changing account permissions.
- Use free tools only unless the owner approves a specific paid item.
- Never send names, phone numbers, email addresses or Salon IDs to any analytics or advertising tool.
- Do not upload client or salon data to advertising platforms.
- Claim only features listed in section 1 or on the live site. No invented testimonials, customer counts or ratings.
- Message only people who have agreed to be contacted.

## 8. Your access
The owner plans to give you full access to run the promotion. Confirm which of these you have before starting:
- **Platform panel:** a login for Marketing settings. The Operations role covers them.
- **Analytics:** Editor or Administrator on the property.
- **Clarity:** project admin.
- **Search Console:** Full user or Owner, after verification.
- **Results sheet:** Editor.
- **Social and business pages:** a role on each channel used.

Full access does not remove the rules in section 7.
