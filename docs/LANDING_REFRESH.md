# Landing structure and provider badges

The hero introduces spaces, vehicle rentals and rakets with category search controls and an illustrative AI-generated image of Aadi on a phone. The existing full-width live map remains in place. Below it: three-step guidance, configured community reviews, available downloads, provider CTA and FAQ. The download section has an explicit dark-teal background to preserve contrast when theme variables are absent.

ProviderBadge is shared across listing details, previews, saved items, provider profiles and admin inspections. Approved roles alone receive the supplied outline role icon and filled verification check; email verification stays a separate user icon. Status, personalized recommendation and Aadi Plus icons use the matching supplied badge components. Accessible labels and tooltips explain each icon without visible badge copy.

No invented testimonials, partners, ratings or store links. Existing configured review and download sources remain authoritative. The hero image is illustrative, not a live product screenshot. The interactive 3D category scenes appear in the provider section, loading near the viewport with illustration fallbacks. The support section also links to private app feedback for signed-in users; each user can update their rating, and administrators can review submissions. Brand colors and Quicksand are preserved; Vue 3 and Tailwind 4 remain in use.

A "Made for the moments that matter" section (`HomeMoments.vue`) follows How it works with three illustrative AI-generated scenes (spaces, vehicles, rakets) served from `public/images/landing/`. They are not real product screenshots or customer stories.

The locally hosted category photographs are no longer displayed on the landing page. Their sources are [Dencor Arnejo's room](https://unsplash.com/photos/ubuoyR_8CEs), [Tiger Ellis Oatley-Summers' van](https://unsplash.com/photos/mjh8cfb_U6k), [Callum Hill's painter](https://unsplash.com/photos/f1UwaROA2UQ), and [Faizur Rehman's designer](https://unsplash.com/photos/pHPzdEHN6Os). They were listed as free under the Unsplash License when selected.

The landing page combines overlapping benefits into the how-it-works steps. The hero title and image, section headings, step markers, and decorative illustrations enter gently once; reduced-motion users see them immediately, and content remains visible if intersection observation is unavailable. The map's Swipe view is limited to widths up to 700px; a saved Swipe preference falls back to Carousel on larger screens without losing the preference.

How it works outlines searching, comparing and requesting, with a link back to the map. Listing previews and billing units on the map remain unchanged.

Validation: the production build and frontend tests passed. Browser checks at desktop and mobile widths covered the landing layout, FAQ, reduced motion, and the map view switcher, including a saved Swipe preference and viewport changes.

## Search visibility

The public home and Explore pages provide server-delivered metadata, canonical URLs and social preview tags. Filtered searches are marked `noindex`; user profiles and authenticated pages are also `noindex`. Full listing details remain behind login and are not included in the sitemap. The dynamic `/robots.txt` links to `/sitemap.xml`, which contains only the public home and Explore URLs.

Set `APP_URL` to the canonical production origin, including `https://`, and refresh Laravel's configuration cache after changing it. The sitemap and metadata use this value, not the incoming host. The site still renders its main content in JavaScript; a no-JavaScript summary is provided, but full server-side rendering would require a separate deployment change. Submit the sitemap in search-engine webmaster tools after deployment; indexing is not guaranteed.
