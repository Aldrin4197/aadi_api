<script setup>
import StatePanel from '@/Components/State/StatePanel.vue';
import StateSkeleton from '@/Components/State/StateSkeleton.vue';
import ListingPreviewModal from '@/Components/Marketplace/ListingPreviewModal.vue';
import ListingCard from '@/Components/Marketplace/ListingCard.vue';
import { computed, ref, watch, nextTick, onMounted, onBeforeUnmount } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { storeToRefs } from 'pinia';
import { useExploreStore } from '@/stores/explore.mjs';
import Layout from '@/Layouts/MarketplaceLayout.vue';
import DiscoveryMap from '@/Components/Marketplace/DiscoveryMap.vue';
import HomeLanding from '@/Components/Marketplace/HomeLanding.vue';
import HomeHero from '@/Components/Marketplace/HomeHero.vue';
import SearchIcon from '@/Components/Marketplace/SearchIcon.vue';
import CityPicker from '@/Components/Marketplace/CityPicker.vue';
import CompareListings from '@/Components/Marketplace/CompareListings.vue';
import ListingCarousel from '@/Components/Marketplace/ListingCarousel.vue';
import ListingImage from '@/Components/Marketplace/ListingImage.vue';
import ListingDirections from '@/Components/Marketplace/ListingDirections.vue';
import { distanceKm, compareKey } from '@/Components/Marketplace/comparison.mjs';
const props=defineProps({results:Object,filters:Object,types:Object,mapItem:Object,mapAction:String,landing:{type:Object,default:()=>({})}});
const exploreStore=useExploreStore();
exploreStore.reset();
exploreStore.syncFilters(props.filters);
const {form,comparisons}=storeToRefs(exploreStore);
onBeforeUnmount(()=>exploreStore.reset());
const page = usePage();
const hasSearched = ref(page.url.includes('?'));
const expanded = ref(!hasSearched.value && page.url.split(/[?#]/)[0] !== '/');
const compactTrigger = ref(null);
onMounted(()=>{if(window.matchMedia('(max-width: 700px), (max-width: 950px) and (max-height: 550px)').matches) expanded.value=false;if(props.mapItem) openMapPanel({item:props.mapItem,action:props.mapAction});});
const serviceLabels = {spaces:'Spaces',haul:'Vehicles',raketeer:'Rakets'};
async function editSearch() { expanded.value=true; await nextTick(); document.getElementById('explorer-query')?.focus({preventScroll:true}); }
async function collapseSearch() { expanded.value=false; filtersOpen.value=false; await nextTick(); compactTrigger.value?.focus({preventScroll:true}); }
const isHome = computed(() => page.url.split(/[?#]/)[0] === '/');
function scrollToMap() {
  document.getElementById('explore-map')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
}
function heroSearch({ service: value, city }) {
  form.value.service = value;
  form.value.type = '';
  if (city) { form.value.locationName = city.label; form.value.lat = city.lat; form.value.lng = city.lng; }
  else { form.value.locationName = ''; form.value.lat = ''; form.value.lng = ''; }
  search(1, () => { scrollToMap(); compactTrigger.value?.focus({ preventScroll: true }); });
}
function heroLocate(value) {
  form.value.service = value;
  form.value.type = '';
  scrollToMap();
  locate();
}
const searchFailed=ref(false), selected=ref(null), loading=ref(false), locationError=ref(''), locating=ref(false), filtersOpen=ref(false), cardsOpen=ref(true), compareDialog=ref(null), compareError=ref(''), listingMode=ref('carousel');
const previewItem=ref(null);
const panelItem=ref(null), panelAction=ref('map'), panelHeading=ref(null), directions=ref(null), directionsRoute=ref(null), directionsOrigin=ref(null), pickingOrigin=ref(false);
const mapListings=computed(()=>panelItem.value && !props.results.data.some(item=>item.id===panelItem.value.id && item.service===panelItem.value.service) ? [...props.results.data,panelItem.value] : props.results.data);
function clearRoute(){directionsRoute.value=null;directionsOrigin.value=null;pickingOrigin.value=false;}
async function openMapPanel({item,action}){
  previewItem.value=null;
  panelItem.value=item;
  panelAction.value=action==='directions' && item.location?.lat!=null && item.location?.lng!=null ? 'directions' : 'map';
  clearRoute(); cardsOpen.value=false; expanded.value=false; selected.value=null;
  await nextTick();
  selected.value=item.id;
  if(isHome.value) scrollToMap();
  panelHeading.value?.focus({preventScroll:true});
}
async function closeMapPanel(){
  const id=panelItem.value?.id;
  panelItem.value=null; clearRoute(); cardsOpen.value=true;
  await nextTick();
  (document.getElementById(`map-card-${id}`)?.querySelector('.market-card-open') || compactTrigger.value)?.focus({preventScroll:true});
}
function toggleCards(){if(panelItem.value && !cardsOpen.value) closeMapPanel();else cardsOpen.value=!cardsOpen.value;}
function openPanelPreview(){previewItem.value=panelItem.value;}
async function closePreview(){previewItem.value=null;if(panelItem.value){await nextTick();panelHeading.value?.focus({preventScroll:true});}}
const center=computed(()=>props.filters.lat!=null&&props.filters.lng!=null?[Number(props.filters.lat),Number(props.filters.lng)]:props.results.data.find(l=>l.location.lat!=null&&l.location.lng!=null)?[props.results.data.find(l=>l.location.lat!=null&&l.location.lng!=null).location.lat,props.results.data.find(l=>l.location.lat!=null&&l.location.lng!=null).location.lng]:[12.0,124.75]);
const headings={spaces:['A place to call yours.','Rooms, homes, and spaces around you.'],haul:['Your next ride is nearby.','Find the right vehicle for wherever life takes you.'],raketeer:['Good help, close to home.','Find local skills and services for your next project.']};
function search(page=1,afterSearch=null){locationError.value='';searchFailed.value=false;loading.value=true;const query=Object.fromEntries(Object.entries({...form.value,page}).filter(([,v])=>v!==''&&v!==null));router.get(isHome.value ? '/' : '/explore',query,{preserveScroll:true,preserveState:true,onSuccess:async()=>{hasSearched.value=true;await collapseSearch();afterSearch?.();},onFinish:()=>loading.value=false,onError:()=>{searchFailed.value=true;locationError.value='Search could not be completed. Check your filters and try again.';}});}
function selectListing(id){panelItem.value=null;clearRoute();selected.value=id;cardsOpen.value=true;}
const isCompared=item=>exploreStore.isCompared(item);
function toggleCompare(item){compareError.value=exploreStore.toggleCompare(item)?'':'Choose up to three listings. Remove one to add another.';}
const distanceLabel=item=>{const km=distanceKm(props.filters.lat,props.filters.lng,item.location.lat,item.location.lng);return km===null?'':`${km.toFixed(1)} km away`;};
const missingCoordinates=computed(()=>props.results.data.filter(l=>l.location.lat==null||l.location.lng==null).length);
watch(()=>props.results,()=>{selected.value=null;panelItem.value=null;clearRoute();});
watch(()=>props.filters,filters=>exploreStore.syncFilters(filters));
function service(value){form.value.service=value;form.value.type='';search();}
function area(coords,name='Map search center'){locationError.value='';form.value.locationName=name;[form.value.lat,form.value.lng]=coords;search();}
function chooseCity(city){area([city.lat,city.lng],city.label);}
function clearLocation(){form.value.lat='';form.value.lng='';form.value.locationName='';search();}
function locate(){locationError.value='';if(!navigator.geolocation){locationError.value='Location is unavailable. Search a city or move the map.';return;}locating.value=true;navigator.geolocation.getCurrentPosition(p=>{locating.value=false;area([p.coords.latitude,p.coords.longitude],'Your current location');},()=>{locating.value=false;locationError.value='Location access failed. Search a city or move the map instead.';},{timeout:10000});}
function clear(){form.value={service:form.value.service,locationName:'',q:'',type:'',minPrice:'',maxPrice:'',radiusKm:10,lat:'',lng:''};search();}
</script>
<template><Layout><Head title="Find properties, vehicles & rakets nearby" />
<main id="main-content">
<HomeHero v-if="isHome" :busy="loading||locating" @search="heroSearch" @locate="heroLocate" />
<section id="explore-map" :class="{'has-comparison':comparisons.length,'is-home':isHome,'results-expanded':cardsOpen && listingMode!=='carousel'}" class="map-explorer" aria-label="Explore nearby listings" tabindex="-1">
<DiscoveryMap :scroll-wheel-zoom="!isHome" :listings="mapListings" :center="center" :selected="selected" :route="directionsRoute" :origin="directionsOrigin" :pick-origin="pickingOrigin" :fit-listings="filters.lat==null" immersive :preview="false" @select="selectListing" @search="area" @pick-origin="directions?.choosePoint($event)" />
<section class="explorer-controls" :class="{'is-initial':!hasSearched&&!isHome&&expanded,'is-compact':!expanded}" aria-label="Search and filter">
<div v-if="!expanded" class="compact-search-bar">
<button ref="compactTrigger" type="button" class="compact-search-summary" aria-label="Edit search and filters" aria-expanded="false" @click="editSearch"><SearchIcon :name="filters.service || 'spaces'"/><span><strong>{{ serviceLabels[filters.service || 'spaces'] }}</strong><small>{{ [filters.q, filters.locationName || 'All locations', filters.type, filters.minPrice != null || filters.maxPrice != null ? 'Price filtered' : ''].filter(Boolean).join(' · ') }}</small></span><SearchIcon name="filters"/><span class="compact-edit-label">Edit</span></button>
<button type="button" class="compact-icon-button" title="Use my location" aria-label="Use my location" :disabled="locating||loading" @click="locate"><SearchIcon name="location"/></button>
<button type="button" class="compact-icon-button" :title="cardsOpen?'Hide listings':'Show listings'" :aria-label="cardsOpen?'Hide listings':'Show listings'" :aria-expanded="cardsOpen" aria-controls="map-results" @click="toggleCards"><SearchIcon name="list"/></button>
</div>
<div v-show="expanded" @keydown.esc="collapseSearch()">
<button type="button" class="search-collapse" aria-label="Collapse search" @click="collapseSearch"><SearchIcon name="close"/></button>
<div class="explorer-heading"><component :is="isHome ? 'h2' : 'h1'" class="explorer-title">Find your nearby.</component><span>{{ headings[form.service][1] }}</span></div>
<div class="service-tabs" aria-label="Service"><button v-for="(label,key) in {spaces:'Spaces',haul:'Vehicles',raketeer:'Rakets'}" :key="key" :aria-pressed="form.service===key" :class="{active:form.service===key}" :disabled="loading" @click="service(key)"><SearchIcon :name="key"/>{{ label }}</button></div>
<form @submit.prevent="search()"><div class="explorer-search"><label><span class="sr-only">Search listings</span><input id="explorer-query" enterkeyhint="search" v-model="form.q" placeholder="Search rooms, vehicles, or services" maxlength="150" /></label><CityPicker :selected="filters.locationName" :disabled="loading" @select="chooseCity" @clear="clearLocation" /><button class="button primary" :disabled="loading"><SearchIcon name="search"/>{{ loading?'Searching…':'Search' }}</button><button type="button" class="button" :aria-expanded="filtersOpen" aria-controls="explorer-filters" @click="filtersOpen=!filtersOpen"><SearchIcon name="filters"/>Filters</button></div>
<div v-show="filtersOpen" id="explorer-filters" class="explorer-filters"><label>Type<select v-model="form.type"><option value="">All types</option><option v-for="type in types[form.service]" :key="type" :value="type">{{ type.replace(/([A-Z])/g,' $1') }}</option></select></label><label>Minimum rate ₱<input v-model="form.minPrice" type="number" min="0" placeholder="Any" /></label><label>Maximum rate ₱<input v-model="form.maxPrice" type="number" :min="form.minPrice||0" placeholder="Any" /></label><label>Search radius<select v-model="form.radiusKm"><option v-for="km in [2,5,10,25,50,100,200]" :key="km" :value="km">{{ km }} km</option></select></label><p>Radius applies around your location or the map search center. Rate filters compare listed amounts, which may have different periods.</p><button class="button primary" :disabled="loading">Apply filters</button><button type="button" class="text-button" @click="clear">Reset</button></div></form>
<div class="explorer-tools"><button class="text-button" :disabled="locating||loading" @click="locate"><SearchIcon name="location"/>{{ locating?'Finding you…':'Use my location' }}</button><button class="text-button" @click="clear" :disabled="loading"><SearchIcon name="reset"/>Clear search</button><button class="text-button" :aria-expanded="cardsOpen" aria-controls="map-results" @click="toggleCards"><SearchIcon name="list"/>{{ cardsOpen?'Hide listings':'Show listings' }}</button></div>
</div>
<p v-if="expanded && filters.lat!=null" class="explorer-area" role="status">Within {{ filters.radiusKm || 10 }} km of {{ filters.locationName || 'map search center' }}</p>
<p v-if="locationError" role="alert" class="explorer-message">{{ locationError }}</p>
<p v-if="expanded && !page.props.auth?.user" class="explorer-hint">Browse, preview, and compare freely. Log in for full listing details.</p>
</section>
<section v-show="cardsOpen" id="map-results" class="map-results" :aria-busy="loading" aria-label="Matching listings">
<div class="map-results-heading"><button v-if="listingMode!=='carousel'" type="button" class="results-map-button" @click="cardsOpen=false">← Map</button><span role="status"><strong>{{ results.meta.total }}</strong> matches · showing {{ results.data.length }} on this page<span v-if="form.lat!==''"> · nearest first</span><span v-if="missingCoordinates"> · {{ missingCoordinates }} without a map location</span></span><div v-if="results.meta.lastPage>1" class="map-pages"><button :disabled="loading||results.meta.currentPage<=1" @click="search(results.meta.currentPage-1)">← Previous</button><span>{{ results.meta.currentPage }}/{{ results.meta.lastPage }}</span><button :disabled="loading||results.meta.currentPage>=results.meta.lastPage" @click="search(results.meta.currentPage+1)">Next →</button></div></div>
<StateSkeleton v-if="loading&&!results.data.length" variant="card" :count="2" label="Loading listings"/><StatePanel v-else-if="!results.data.length&&searchFailed" class="map-empty" kind="error" title="Search could not be completed" description="Check your connection and filters, then try again."><button class="button primary" @click="search()">Try again</button></StatePanel><StatePanel v-else-if="!results.data.length" class="map-empty" kind="no-results" title="No matches nearby yet" :description="filters.locationName ? 'No listings match your filters near '+filters.locationName+'. Try a wider radius or fewer filters.' : 'Try another city or fewer filters.'"><button class="button" @click="clear">Reset search</button></StatePanel>
<ListingCarousel v-else :selected-id="selected" :reset-key="results.data.map(item=>item.service+item.id).join(',')" :visible="cardsOpen" @mode-change="listingMode=$event"><ListingCard v-for="item in results.data" :key="item.service+item.id" :id="'map-card-'+item.id" class="map-listing" :class="{selected:selected===item.id}" :listing="item" :distance="distanceLabel(item)" comparable :compared="isCompared(item)" :compare-full="comparisons.length>=3" @compare="toggleCompare" @open="previewItem=$event" /></ListingCarousel>
</section>
<aside v-if="panelItem" class="explore-directions" aria-label="Selected listing">
  <div class="map-panel-heading">
    <h2 ref="panelHeading" tabindex="-1">{{ panelItem.title }}</h2>
    <button type="button" aria-label="Close selected listing" title="Close" @click="closeMapPanel"><SearchIcon name="close"/></button>
  </div>
  <template v-if="panelAction==='map'">
    <p>{{ panelItem.location?.city || panelItem.location?.address || 'Location not provided' }}</p>
    <p v-if="panelItem.location?.lat==null || panelItem.location?.lng==null" role="status">This listing does not have a map location. View the listing for more details.</p>
    <div class="map-panel-actions">
      <button type="button" @click="openPanelPreview">View preview</button>
      <button type="button" :disabled="panelItem.location?.lat==null || panelItem.location?.lng==null" :aria-label="`Directions to ${panelItem.title}`" title="Directions" @click="panelAction='directions'"><SearchIcon name="directions"/></button>
    </div>
  </template>
  <ListingDirections v-else :key="panelItem.service+panelItem.id" ref="directions" :listing="panelItem" compact @route="directionsRoute=$event" @origin="directionsOrigin=$event" @pick="pickingOrigin=$event" @close="panelAction='map'" />
</aside>
<ListingPreviewModal v-if="previewItem" :item="previewItem" map-context @map="openMapPanel" @close="closePreview" />
<div v-if="comparisons.length" class="map-compare-bar" aria-label="Selected listings for comparison">
  <div class="compare-thumbnails" aria-hidden="true"><ListingImage v-for="item in comparisons" :key="compareKey(item)" :src="item.photos?.[0]" alt="" :service="item.service" :type="item.type" /></div>
  <div class="compare-count"><strong>{{ comparisons.length }} {{ comparisons.length === 1 ? 'find' : 'finds' }} selected</strong><small>Choose up to 3 listings</small></div>
  <button class="compare-clear" @click="comparisons=[];compareError=''">Clear</button><button class="button primary" :disabled="comparisons.length<2" @click="compareDialog.open()">Compare <span aria-hidden="true">→</span></button>
  <span v-if="compareError" role="status" class="compare-limit">{{ compareError }}</span>
</div>
<CompareListings ref="compareDialog" :items="comparisons" :distance-label="distanceLabel" @remove="toggleCompare" />
</section>
<template v-if="isHome">
  <HomeLanding :content="landing" />
</template>
</main>
</Layout></template>

<style scoped>
.explore-directions { position:absolute; z-index:510; left:24px; bottom:24px; width:min(340px,calc(100% - 48px)); max-height:calc(100% - 140px); overflow:auto; padding:12px; border:1px solid var(--ds-border, #dce8e3); border-radius:16px; background:var(--ds-bg-surface, #fff); color:var(--ds-text-strong, #183e3c); box-shadow:0 6px 24px rgb(18 43 40 / .12); }
.has-comparison .explore-directions { bottom:110px; }
.map-panel-heading { display:flex; align-items:start; justify-content:space-between; gap:8px; }
.map-panel-heading h2 { margin:0; font-size:16px; overflow-wrap:anywhere; }
.map-panel-heading button, .map-panel-actions button { min-height:44px; padding:8px 12px; border:1px solid var(--ds-border, #dce8e3); border-radius:8px; background:var(--ds-bg-surface, #fff); color:inherit; font:inherit; cursor:pointer; }
.map-panel-heading button { display:grid; place-items:center; width:44px; padding:0; }
.map-panel-actions { display:flex; gap:8px; }
.map-panel-actions button:disabled { cursor:not-allowed; opacity:.65; }
.explore-directions p { font-size:13px; }
.explore-directions :deep(.directions-panel) { padding:8px 0 0; border:0; box-shadow:none; }
@media(max-width:700px), (max-width:950px) and (max-height:550px) {
  .explore-directions { left:12px; bottom:12px; width:min(340px,calc(100% - 24px)); max-height:40%; }
  .has-comparison .explore-directions { bottom:100px; max-height:calc(40% - 60px); }
}
</style>
