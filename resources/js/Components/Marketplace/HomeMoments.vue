<script setup>
const moments = [
    { key: 'spaces', label: 'Spaces', title: 'Find a place that fits.', text: 'Browse nearby rooms and bedspaces on the map, then send a viewing request.', image: '/images/landing/find-a-space.jpg', alt: 'Illustration of a person searching for a bedspace on a phone showing an example Aadi map and a viewing request notification' },
    { key: 'vehicles', label: 'Vehicles', title: 'Get the right ride.', text: 'Check vehicles near you and ask owners about the dates you need.', image: '/images/landing/rent-a-vehicle.jpg', alt: 'Illustration of a smiling woman beside moving boxes reading a phone notification that a van is free on Saturday' },
    { key: 'rakets', label: 'Rakets', title: 'Hire a local raketeer.', text: 'Discover skilled people nearby, from repairs to everyday jobs, and get in touch.', image: '/images/landing/hire-a-raketeer.jpg', alt: 'Illustration of a smiling craftsman in his workshop reading a phone notification asking if he can repair a chair' },
];
</script>

<template>
    <section id="aadi-moments" class="landing-section moments" aria-labelledby="moments-title">
        <div class="landing-section-heading">
            <div><p class="landing-kicker">EVERYDAY PLANS, SORTED</p><h2 id="moments-title">Made for the moments that matter.</h2></div>
            <p>Illustrative scenes of how people and providers can connect on Aadi.</p>
        </div>
        <ul class="moments-grid">
            <li v-for="moment in moments" :key="moment.key" class="moment">
                <figure>
                    <img :src="moment.image" :alt="moment.alt" width="1672" height="941" loading="lazy" decoding="async" />
                </figure>
                <div class="moment-body">
                    <span class="moment-label">{{ moment.label }}</span>
                    <h3>{{ moment.title }}</h3>
                    <p>{{ moment.text }}</p>
                </div>
            </li>
        </ul>
    </section>
</template>

<style scoped>
.moments-grid { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
.moment { display: flex; flex-direction: column; border: 1px solid var(--line); border-radius: 20px; overflow: hidden; background: #fff; }
.moment figure { margin: 0; aspect-ratio: 16 / 9; background: #edf6f2; overflow: hidden; }
.moment img { display: block; width: 100%; height: 100%; object-fit: cover; }
.moment-body { padding: 22px 24px 26px; }
.moment-label { display: inline-block; margin-bottom: 10px; font-size: var(--aadi-type-caption); font-weight: 700; letter-spacing: .09em; text-transform: uppercase; color: #12675f; }
.moment h3 { margin: 0 0 8px; }
.moment p { margin: 0; font-size: var(--aadi-type-body); }
@media (max-width: 1000px) { .moments-grid { grid-template-columns: 1fr; max-width: 640px; } }
@media (max-width: 700px) { .moments-grid { gap: 18px; } .moment-body { padding: 18px 20px 22px; } }
</style>
