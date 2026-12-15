<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\{ListingBadgeService, Marketplace};
use App\Support\AdminTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
class UserListingsController extends Controller {
    private const ROLE_FIELDS = ['spaces'=>'landlord_status','haul'=>'vehicle_owner_status','raketeer'=>'service_provider_status'];
    public function users(Request $request) {
        $filters=$request->validate([
            'q'=>'nullable|string|max:150',
            'role'=>['nullable',Rule::in(array_keys(self::ROLE_FIELDS))],
            'roleStatus'=>['nullable',Rule::in(['approved','pending','rejected','none'])],
            'listings'=>['nullable',Rule::in(['with','without'])],
            'email'=>['nullable',Rule::in(['verified','unverified'])],
            'account'=>['nullable',Rule::in(['active','restricted','deleting','plus'])],
        ]);
        $query=User::query()->select(['id','name','email','email_verified_at','is_admin','avatar_path','avatar_url','landlord_status','vehicle_owner_status','service_provider_status','restriction_type','restriction_reason','restricted_until','deletion_scheduled_for','aadi_plus_until','created_at'])
            ->withCount(['listings'=>fn($q)=>$q->where('category','space_rental'),'vehicleListings','serviceListings']);
        if (!empty($filters['q'])) { $like=AdminTable::like($filters['q']); $query->where(fn($q)=>$q->where('name','like',$like)->orWhere('email','like',$like)); }
        $fields=!empty($filters['role']) ? [self::ROLE_FIELDS[$filters['role']]] : array_values(self::ROLE_FIELDS);
        $status=$filters['roleStatus'] ?? null;
        if ($status==='none') foreach ($fields as $field) $query->where(fn($q)=>$q->where($field,'none')->orWhereNull($field));
        elseif ($status) $query->where(function($q) use ($fields,$status){ foreach ($fields as $field) $q->orWhere($field,$status); });
        elseif (!empty($filters['role'])) $query->where($fields[0],'!=','none')->whereNotNull($fields[0]);
        $total='(listings_count + vehicle_listings_count + service_listings_count)';
        $spaces=fn($q)=>$q->where('category','space_rental');
        if (($filters['listings'] ?? null)==='with') $query->where(fn($q)=>$q->whereHas('listings',$spaces)->orHas('vehicleListings')->orHas('serviceListings'));
        if (($filters['listings'] ?? null)==='without') $query->whereDoesntHave('listings',$spaces)->doesntHave('vehicleListings')->doesntHave('serviceListings');
        if (($filters['email'] ?? null)==='verified') $query->whereNotNull('email_verified_at');
        if (($filters['email'] ?? null)==='unverified') $query->whereNull('email_verified_at');
        $restricted=fn($q)=>$q->whereNotNull('restriction_type')->where(fn($r)=>$r->where('restriction_type','!=','locked')->orWhere('restricted_until','>',now()));
        match ($filters['account'] ?? null) {
            'restricted'=>$query->where($restricted)->whereNull('deletion_scheduled_for'),
            'deleting'=>$query->whereNotNull('deletion_scheduled_for'),
            'plus'=>$query->where('aadi_plus_until','>',now()),
            'active'=>$query->whereNull('deletion_scheduled_for')->whereNot($restricted),
            default=>null,
        };
        $approved='(CASE WHEN landlord_status=\'approved\' THEN 1 ELSE 0 END + CASE WHEN vehicle_owner_status=\'approved\' THEN 1 ELSE 0 END + CASE WHEN service_provider_status=\'approved\' THEN 1 ELSE 0 END)';
        $sort=AdminTable::sort($request,$query,[
            'name'=>'name','email'=>'email','joined'=>'created_at',
            'listings'=>fn($q,$dir)=>$q->orderByRaw("$total $dir"),
            'roles'=>fn($q,$dir)=>$q->orderByRaw("$approved $dir"),
        ],'joined');
        $summary=[
            'total'=>User::count(),
            'providers'=>User::where(fn($q)=>$q->where('landlord_status','approved')->orWhere('vehicle_owner_status','approved')->orWhere('service_provider_status','approved'))->count(),
            'pending'=>User::where(fn($q)=>$q->where('landlord_status','pending')->orWhere('vehicle_owner_status','pending')->orWhere('service_provider_status','pending'))->count(),
        ];
        $page=$query->paginate(AdminTable::perPage($request))->withQueryString();
        $history=DB::table('account_restriction_events')->whereIn('user_id',$page->getCollection()->pluck('id'))
            ->leftJoin('users as admins','admins.id','=','account_restriction_events.admin_id')
            ->orderByDesc('account_restriction_events.id')
            ->get(['account_restriction_events.user_id','account_restriction_events.action','account_restriction_events.reason','account_restriction_events.until','account_restriction_events.created_at','admins.name as admin'])
            ->groupBy('user_id');
        $page->through(fn(User $user)=>[
            ...$user->toArray(),
            ...$user->only(['restriction_type','restriction_reason','restricted_until']),
            'deletion_scheduled_for'=>$user->deletion_scheduled_for?->toIso8601String(),
            'aadi_plus_until'=>$user->aadi_plus_until?->toIso8601String(),
            'restricted'=>$user->isRestricted(),
            'aadiPlus'=>$user->hasAadiPlus(),
            'history'=>($history[$user->id] ?? collect())->map(fn($row)=>collect($row)->except('user_id'))->values(),
        ]);
        return Inertia::render('Admin/Users/Index',['users'=>$page,'filters'=>$filters,...$sort,'summary'=>$summary,'restrictionReasons'=>AccountRestrictionController::REASONS,'deletionReasons'=>\App\Models\AccountDeletion::ADMIN_REASONS]);
    }
    public function show(Request $request, User $user, Marketplace $market) {
        $filters=$request->validate(['service'=>['sometimes',Rule::in(array_keys(Marketplace::TYPES))],'page'=>'sometimes|integer|min:1']);
        $service=$filters['service'] ?? 'spaces';$counts=[];
        foreach (array_keys(Marketplace::TYPES) as $type) {
            $q=$market->model($type)::where($type==='raketeer'?'provider_id':'owner_id',$user->id);
            if ($type==='spaces') $q->where('category','space_rental');
            $counts[$type]=$q->count();
        }
        $query=$market->model($service)::where($service==='raketeer'?'provider_id':'owner_id',$user->id)->with($service==='raketeer'?'provider':'owner');
        if ($service==='spaces') $query->where('category','space_rental');
        $page=$query->latest()->paginate(AdminTable::perPage($request, 12, [12, 24, 48]))->withQueryString();
        $booked=array_flip(app(\App\Services\ListingAvailability::class)->bookedIds($service,$page->getCollection()->pluck('id')->all()));
        $badges=app(ListingBadgeService::class)->forRecords($page->getCollection(),$service,null,$booked);
        $results=$page->through(fn($record)=>[
            ...$market->dto($record,$service,null,$badges[(string)$record->id],isset($booked[(string)$record->id])),
            'sourceStatus'=>$record->status instanceof \BackedEnum ? $record->status->value : $record->status,
            'updatedAt'=>$record->updated_at?->toIso8601String(),
        ]);
        return Inertia::render('Admin/Users/Listings',[
            'owner'=>[...$user->only(['id','name','email','avatar_url','landlord_status','vehicle_owner_status','service_provider_status','is_admin','restriction_type','restriction_reason','restricted_until']), 'deletion_scheduled_for'=>$user->deletion_scheduled_for?->toIso8601String(), 'aadi_plus_until'=>$user->aadi_plus_until?->toIso8601String(), 'restricted'=>$user->isRestricted(), 'aadiPlus'=>$user->hasAadiPlus()],
            'restrictionReasons'=>AccountRestrictionController::REASONS,
            'deletionReasons'=>\App\Models\AccountDeletion::ADMIN_REASONS,
            'restrictionHistory'=>DB::table('account_restriction_events')->where('user_id', $user->id)
                ->leftJoin('users as admins', 'admins.id', '=', 'account_restriction_events.admin_id')
                ->orderByDesc('account_restriction_events.id')
                ->get(['account_restriction_events.action', 'account_restriction_events.reason', 'account_restriction_events.until', 'account_restriction_events.created_at', 'admins.name as admin']),
            'results'=>$results,'counts'=>$counts,'service'=>$service,
        ]);
    }
}
