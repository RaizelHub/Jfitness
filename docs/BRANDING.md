# JFitness Gym branding

The Phase 06B.4 logo supplied by JFitness is the source artwork. Its orange kettlebell, white barbell, distressed wordmark and EST. 2020 appear together wherever space allows. Use the cropped original mark for small icons on a black field. Retain the black background to preserve the distressed detail.

| Asset                                                        | Use                                                                                                              |
| ------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------- |
| `public/brand/logo-original.png`                             | Unmodified 363 × 347 master for handover and publication.                                                        |
| `public/brand/logo.webp`                                     | Optimized 182 × 174 version for site navigation, account screens, admin and receipts.                            |
| `public/brand/logo-mark.png`                                 | Cropped kettlebell and barbell from the source for collapsed navigation.                                         |
| `public/brand/favicon.png`                                   | 64 × 64 browser icon.                                                                                            |
| `public/brand/app-icon-192.png`, `public/brand/app-icon.png` | 192 × 192 and 512 × 512 PWA icons. The larger padded icon is suitable as the source for future app icon exports. |

The visual palette is orange `#FF961C`, dark page `#0D0D0D`, surface `#1C1C1C`, white `#FFFFFF` and neutral gray. The website uses Barlow Condensed for display headings and Instrument Sans for body and controls. The public and sign-in pages use the dark palette, and the authenticated application keeps the existing appearance setting. The [CSS variables](../resources/css/app.css) and [platform-independent TypeScript tokens](../resources/js/lib/brand.ts) carry the same core values for future React Native work.

## Photography

The seven originals were made with the built-in ImageGen tool, then resized and encoded locally as WebP. Each prompt described a fictional gym and requested photorealistic editorial photography in charcoal and orange, with no lettering, branding or watermarks. The public site and sign-in layout identify this imagery as illustrative. Replace it with approved facility photography when available and update the captions and alt text at the same time.

| Files under `public/brand/photos`         | Placement and generation brief                                                                                                                   |
| ----------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| `hero-1536.webp`, `hero-768.webp`         | Landing hero. Low-angle, wide image of a Filipino athlete training with a barbell, orange rack on the right and dark negative space on the left. |
| `interior-1000.webp`, `interior-520.webp` | Gym introduction. Empty industrial gym, long diagonal dumbbell rack in front and orange squat racks behind.                                      |
| `strength-800.webp`                       | Features gallery. Adult Filipina completing a controlled dumbbell set in warm sidelighting.                                                      |
| `equipment-800.webp`                      | Features gallery. Close view of matte iron plates, bar knurling and scuffed orange steel.                                                        |
| `functional-800.webp`                     | Features gallery. Low-angle photograph of a sled push on dark gym turf.                                                                          |
| `auth-900.webp`                           | Desktop authentication. Portrait framing of an athlete resting between sets beside an orange squat rack.                                         |
| `mobile-1100.webp`, `mobile-640.webp`     | Android preview backdrop. Dark concrete and steel with a partial orange rack and room for the separately built phone preview.                    |

## Public information and Android release

The Gym Rates section transcribes the official rates as supplied in the Phase 06B.4 brief. The brief was the source for the poster wording because the logo was the only image attachment available. Keep “Non-Member, 1st and 2nd payment” until the gym owner confirms its interpretation. Online offerings show current published, unarchived gym access offerings and their base prices. Member eligibility, promotions and final quotes are still governed by the member portal.

The contact section uses the verified Malaybalay City, Bukidnon location. Add an address, hours or direct contact details when the gym provides them. The Android panel displays Coming Soon until `JFITNESS_ANDROID_APK_URL` is configured with an approved HTTPS download. Set `JFITNESS_ANDROID_VERSION` and `JFITNESS_ANDROID_RELEASE_INFORMATION` alongside the URL for a verified release. The frontend design reference named in the brief was not included, so the website follows the written design direction and actual logo.

## Resend dashboard migration

Apply branding to the existing 12 templates in the Resend dashboard. Use the [template and variable inventory](RESEND.md#configuration-and-event-map) when reviewing the published versions.

1. Review each template in a draft. Replace the lime accent in buttons, links and dividers with JFitness orange. Use `#0D0D0D` text on orange buttons and dark neutrals for supporting panels. On a white email background, use dark text for ordinary links and body copy.
2. Replace the old JF graphic with the supplied logo. Publish the approved logo at a stable, publicly accessible HTTPS asset URL. Use the real full logo and alt text “JFitness Gym”, keep the artwork proportional and retain its black field.
3. Preserve IDs, subjects, variable names and types, event triggers, verification expiry and all reset behavior. Keep click tracking disabled for password recovery. Review image blocking, mobile layout, typography, escaped variables and CTA contrast in the preview.
4. Publish revisions in place only once the owner approves the previews. Use the existing dry run followed by an explicitly authorized recipient test. Verify reset separately under its HTTPS and verified-sender requirements.
