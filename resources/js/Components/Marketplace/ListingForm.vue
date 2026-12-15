<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import BrowserDraftNotice from '@/Components/BrowserDraftNotice.vue';
import FormSummary from '@/Components/State/FormSummary.vue';
import { IMAGE_UPLOAD_TYPES, formatUploadSize, isSupportedUpload } from '@/Components/fileUpload.mjs';
import AddressCityField from '@/Components/AddressCityField.vue';
import { useBrowserDraft } from '@/composables/useBrowserDraft.mjs';
import DiscoveryMap from '@/Components/Marketplace/DiscoveryMap.vue';
const props=defineProps({service:String,listing:Object,types:Array,rentalPeriods:Object,approved:Boolean,modal:Boolean});
const emit=defineEmits(['close','saved']);
const form=useForm({title:props.listing?.title||'',description:props.listing?.description||'',type:props.listing?.type||props.types[0],price:props.listing?.price??'',priceUnit:props.listing?.priceUnit||({spaces:'month',haul:'day',raketeer:'job'}[props.service]),status:props.listing?.status||'draft',location:{lat:props.listing?.location.lat??12.0,lng:props.listing?.location.lng??124.75,address:props.listing?.location.address||'',city:props.listing?.location.city||''},photos:[...(props.listing?.photos||[])],details:props.listing?.details?.brand?{...props.listing.details}:{brand:'',model:'',year:new Date().getFullYear()},minimumStayMonths:props.listing?.minimumStayMonths??'',contractRules:props.listing?.contractRules??'',driverAvailable:props.listing?.driverAvailable??false});
const page=usePage();
const photoLimit=Math.max(Math.min(page.props.auth?.perks?.listingPhotos??12,12),props.listing?.photos?.length||0);
const {pending,error: draftError,blocked,reloadRequired,changedOnServer,restore,discard,continueWithoutDrafts,complete}=useBrowserDraft({
  userId:()=>page.props.auth?.user?.id,kind:'listing',service:()=>props.service,id:()=>props.listing?.id??'new',
  select:()=>({title:form.title,description:form.description,type:form.type,price:form.price,priceUnit:form.priceUnit,status:form.status,details:{brand:form.details.brand||'',model:form.details.model||'',year:form.details.year??''}}),
  apply:data=>{Object.assign(form,{title:data.title,description:data.description,type:data.type,price:data.price,priceUnit:data.priceUnit,status:data.status});Object.assign(form.details,data.details);},
});
const uploading=ref(false),uploadError=ref(''),locationError=ref(''),photoQueue=ref([]);
let photoSequence=0,uploadController=null,disposed=false;
function featurePhoto(index){const [photo]=form.photos.splice(index,1);form.photos.unshift(photo);}
function save(){if(uploading.value)return;if(photoQueue.value.length){uploadError.value='Retry or remove the remaining photos before saving.';return;}const url=`/my-listings/${props.service}`;const options={preserveScroll:props.modal,onSuccess:()=>{complete();if(props.modal)emit('saved');}};if(props.listing)form.put(url+'/'+props.listing.id,options);else form.post(url,options);}
function requestClose(){if(form.processing)return;if((form.isDirty||photoQueue.value.length)&&!window.confirm('Close without saving? Some changes, including location and photos, will be lost.'))return;emit('close');}
defineExpose({requestClose});
function removeQueuedPhoto(item){if(item.preview)URL.revokeObjectURL(item.preview);photoQueue.value=photoQueue.value.filter(entry=>entry.id!==item.id);uploadError.value='';}
function choosePhotos(event){
  uploadError.value='';
  const files=Array.from(event.target.files||[]);
  event.target.value='';
  if(files.length+form.photos.length+photoQueue.value.length>photoLimit){uploadError.value=`You can add up to ${photoLimit} photos.${page.props.auth?.perks?.enabled&&!page.props.auth?.user?.aadiPlus?' Aadi Plus members can add more.':''}`;return;}
  for(const file of files){
    const valid=isSupportedUpload(file,IMAGE_UPLOAD_TYPES);
    photoQueue.value.push({id:++photoSequence,file,preview:valid?URL.createObjectURL(file):'',status:valid?'queued':'invalid',progress:0,error:valid?'':'Choose a JPG, PNG, or WebP image up to 5 MB.'});
  }
  processPhotos();
}
async function processPhotos(){
  if(uploading.value)return;
  uploading.value=true;
  try{
    let item;
    while(!disposed && (item=photoQueue.value.find(entry=>entry.status==='queued'))){
      item.status='uploading';item.error='';item.progress=0;
      uploadController=new AbortController();
      const data=new FormData();data.append('photo',item.file);
      try{
        const response=await axios.post('/listing-photos',data,{signal:uploadController.signal,onUploadProgress:event=>{if(event.total)item.progress=Math.round(event.loaded/event.total*100);}});
        if(!disposed){form.photos.push(response.data.url);removeQueuedPhoto(item);}
      }catch(error){
        if(!disposed){item.status='failed';item.error=axios.isCancel(error)?'Upload cancelled. Retry or remove this photo.':(error.response?.data?.message||'Upload failed. Please try again.');}
      }finally{uploadController=null;}
    }
  }finally{uploading.value=false;}
}
function retryPhoto(item){item.status='queued';processPhotos();}
function locate(){
  locationError.value='';
  if(!navigator.geolocation){locationError.value='Location is unavailable. Set the point on the map instead.';return;}
  navigator.geolocation.getCurrentPosition(p=>{form.location.lat=p.coords.latitude;form.location.lng=p.coords.longitude;},()=>locationError.value='Could not get location. Set the point on the map instead.',{timeout:10000});
}
onBeforeUnmount(()=>{disposed=true;uploadController?.abort();photoQueue.value.forEach(item=>{if(item.preview)URL.revokeObjectURL(item.preview);});});
</script>
<template><div>
<BrowserDraftNotice :pending="pending" :blocked="blocked" :reload-required="reloadRequired" :changed-on-server="changedOnServer" :error="draftError" excluded="location, photos, minimum stay, contract rules and driver availability" @restore="restore" @discard="discard" @continue="continueWithoutDrafts"/>
<FormSummary :errors="form.errors" :labels="{ title:'Title', description:'Description', type:'Type', price:'Price', priceUnit:'Price period', status:'Status', 'details.brand':'Brand', 'details.model':'Model', 'details.year':'Year', minimumStayMonths:'Minimum stay', contractRules:'Contract rules', driverAvailable:'Driver availability', 'location.address':'Address', 'location.city':'City', 'location.lat':'Latitude', 'location.lng':'Longitude', photos:'Photos' }"/>
<form v-if="!pending && !blocked" @submit.prevent="save" class="listing-form"><section class="form-section"><h2>01 · The essentials</h2><label>Title<input v-model="form.title" name="title" :aria-invalid="!!form.errors.title" :aria-describedby="form.errors.title?'listing-title-error':undefined" required maxlength="255" placeholder="Give your listing a clear, helpful title"/><span v-if="form.errors.title" id="listing-title-error" class="error">{{ form.errors.title }}</span></label><label>Description<textarea v-model="form.description" name="description" :aria-invalid="!!form.errors.description" :aria-describedby="form.errors.description?'listing-description-error':undefined" required rows="5" maxlength="10000" placeholder="What should someone know before they choose this listing?"/><span v-if="form.errors.description" id="listing-description-error" class="error">{{ form.errors.description }}</span></label><div class="field-row"><label>Type<select v-model="form.type" name="type"><option v-for="type in types" :value="type">{{ type.replace(/([A-Z])/g,' $1') }}</option></select></label><label>Price (PHP)<input v-model="form.price" name="price" :aria-invalid="!!form.errors.price" :aria-describedby="form.errors.price?'listing-price-error':undefined" type="number" required min="0" max="99999999.99" step="0.01"/><span v-if="form.errors.price" id="listing-price-error" class="error">{{ form.errors.price }}</span></label><label v-if="service==='spaces'">Rental price period<select v-model="form.priceUnit" name="priceUnit" required><option v-for="(label, value) in rentalPeriods" :key="value" :value="value">{{ label }}</option></select></label><label v-if="service==='raketeer'">Per<select v-model="form.priceUnit" name="priceUnit"><option value="job">Job</option><option value="hour">Hour</option></select></label></div><div v-if="service==='haul'" class="field-row"><label>Brand<input v-model="form.details.brand" name="details.brand" required/></label><label>Model<input v-model="form.details.model" name="details.model" required/></label><label>Year<input v-model="form.details.year" name="details.year" type="number" min="1950" :max="new Date().getFullYear()+1" required/></label></div></section>
<section v-if="service==='spaces'" class="form-section"><h2>Rental contract</h2><label>Minimum stay in months (optional)<input v-model="form.minimumStayMonths" name="minimumStayMonths" type="number" min="1" max="1200" step="1"/></label><label>Additional contract rules (optional)<textarea v-model="form.contractRules" name="contractRules" rows="4" maxlength="5000" placeholder="Describe any other rental conditions."></textarea></label></section>
<section v-if="service==='haul'" class="form-section"><h2>Driver availability</h2><label><input v-model="form.driverAvailable" name="driverAvailable" type="checkbox"/> A driver can be requested for this vehicle</label><p>Driver availability and any additional charge are confirmed directly with the customer.</p></section>
<section class="form-section"><h2>02 · Location</h2><p>Choose where this listing appears. For a raket, use the center of the area you serve. Selecting a city does not move the map pin; set the pin or coordinates separately.</p><label v-if="service==='spaces'">Address<input v-model="form.location.address" name="location.address" :aria-invalid="!!form.errors['location.address']" :aria-describedby="form.errors['location.address']?'listing-address-error':undefined" required maxlength="255" autocomplete="street-address"/><span v-if="form.errors['location.address']" id="listing-address-error" class="error">{{ form.errors['location.address'] }}</span></label><div v-else><label for="listing-area">Address / service area</label><AddressCityField id="listing-area" v-model="form.location.address" name="location.address" required area/></div><div v-if="service==='spaces'"><label for="listing-city">City</label><AddressCityField id="listing-city" v-model="form.location.city" name="location.city"/></div><div class="field-row"><label>Latitude<input v-model.number="form.location.lat" name="location.lat" type="number" min="-90" max="90" step="any" required/></label><label>Longitude<input v-model.number="form.location.lng" name="location.lng" type="number" min="-180" max="180" step="any" required/></label><button type="button" class="button" @click="locate">Use my location</button></div><p v-if="locationError" role="alert" class="error">{{ locationError }}</p><DiscoveryMap pick :center="[Number(form.location.lat),Number(form.location.lng)]" :listings="[{id:'location',title:'Listing location',price:Number(form.price)||0,location:form.location}]" @pick="([lat,lng])=>{form.location.lat=lat;form.location.lng=lng;}"/></section>
<section class="form-section"><h2>03 · Photos</h2><p id="listing-photo-help">Up to {{ photoLimit }} JPG, PNG, or WebP photos, 5 MB each. Choose one featured photo for search cards and previews. Selecting a featured photo moves it to the front of the gallery.</p><label class="photo-upload-picker" :class="{ 'is-disabled': uploading }"><span>{{ uploading ? 'Uploading photos…' : 'Choose photos' }}</span><input type="file" name="photos" accept="image/jpeg,image/png,image/webp" multiple :disabled="uploading" aria-describedby="listing-photo-help" @change="choosePhotos"/></label><p v-if="uploadError" role="alert" class="error">{{ uploadError }}</p><p class="photo-editor-count" aria-live="polite">{{ form.photos.length }} / {{ photoLimit }} photos · {{ form.photos.length ? 'One featured photo selected' : 'No photos added yet' }}</p><div v-if="photoQueue.length" class="photo-upload-queue" aria-label="Photo uploads"><div v-for="item in photoQueue" :key="item.id" class="photo-upload-item"><img v-if="item.preview" :src="item.preview" alt=""/><div class="photo-upload-details"><strong>{{ item.file.name }}</strong><span>{{ formatUploadSize(item.file) }} · {{ item.file.type || 'Unknown file type' }}</span><template v-if="item.status==='uploading'"><progress :value="item.progress" max="100" :aria-label="`Uploading ${item.file.name}`"/><span role="status">{{ item.progress === 100 ? 'Processing photo…' : `Uploading ${item.progress}%` }}</span><button type="button" class="text-button" @click="uploadController?.abort()">Cancel upload</button></template><span v-else-if="item.status==='queued'">Waiting to upload</span><template v-else><span class="error" role="alert">{{ item.error }}</span><button v-if="item.status==='failed'" type="button" class="text-button" @click="retryPhoto(item)">Retry {{ item.file.name }}</button><button type="button" class="text-button" @click="removeQueuedPhoto(item)">Remove {{ item.file.name }}</button></template></div></div></div><div class="photo-grid"><div v-for="(photo,i) in form.photos" :key="photo" class="photo-editor-item"><img :src="photo" :alt="`Photo ${i+1}`"/><div class="photo-editor-actions"><button type="button" class="button" :aria-pressed="i===0" :disabled="uploading" @click="featurePhoto(i)">{{ i===0 ? 'Featured photo' : 'Set as featured' }}</button><button type="button" class="text-button" :aria-label="`Remove photo ${i+1}`" :disabled="uploading" @click="form.photos.splice(i,1)">Remove</button></div></div></div></section>
<section class="form-section"><h2>04 · Ready when you are</h2><p v-if="!approved">The listing owner must be approved for this role before publication.</p><label>Status<select v-model="form.status" name="status"><option value="draft">Draft — only visible to you and administrators</option><option v-if="approved" value="active">Published — visible in search</option><option value="reserved">{{ service==='raketeer'?'Busy':service==='haul'?'Maintenance':'Reserved' }} — hidden from search</option><option v-if="service!=='raketeer'" value="rented">Rented — hidden from search</option><option v-if="service==='spaces'" value="archived">Archived — hidden from search</option></select></label><div class="actions"><button class="button primary" :disabled="form.processing||uploading">{{ form.processing?'Saving…':'Save listing' }}</button><button v-if="modal" type="button" class="button" :disabled="form.processing" @click="requestClose">Cancel</button><Link v-else href="/my-listings" class="button">Cancel</Link></div></section></form></div></template>
<style scoped>
.photo-upload-picker { position:relative; display:inline-flex; align-items:center; justify-content:center; width:fit-content; min-height:44px; padding:0 16px; border:1px solid var(--ds-border); border-radius:var(--ds-radius-md); background:var(--ds-bg-surface); color:var(--ds-text); font-size:var(--aadi-type-body); font-weight:700; cursor:pointer; }
.photo-upload-picker input { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
.photo-upload-picker:focus-within { outline:2px solid var(--ds-focus); outline-offset:2px; }
.photo-upload-picker.is-disabled { color:var(--ds-text-muted); background:var(--ds-bg-subtle); cursor:wait; }
.photo-upload-queue { display:grid; gap:12px; margin-top:16px; }
.photo-upload-item { display:flex; gap:12px; padding:12px; border:1px solid var(--ds-border); border-radius:var(--ds-radius-md); background:var(--ds-bg-subtle); }
.photo-upload-item img { width:64px; height:64px; flex:none; border-radius:var(--ds-radius-md); object-fit:cover; }
.photo-upload-details { display:flex; flex:1; min-width:0; flex-direction:column; align-items:flex-start; gap:4px; font-size:var(--aadi-type-caption); overflow-wrap:anywhere; }
.photo-upload-details strong { color:var(--ds-text); }
.photo-upload-details progress { width:100%; accent-color:var(--ds-accent); }
.photo-upload-details .text-button { min-height:44px; }
.form-section > p.error { color:var(--ds-danger-text); }
</style>
