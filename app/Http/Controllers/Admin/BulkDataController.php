<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Service,ServiceCategory,Staff,Room,Section,Product,Supplier,Customer};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BulkDataController extends Controller
{
    private array $sets = [
        'services'=>['label'=>'Services','model'=>Service::class,'perm'=>'services.manage','sample'=>['name'=>'Swedish Massage','category_id'=>1,'code'=>'MASS-60','description'=>'Relaxing full body massage','duration_min'=>60,'buffer_min'=>10,'price_cents'=>6500,'deposit_cents'=>0,'commission_type'=>'percent','commission_value'=>10,'section_id'=>'','is_timed'=>1,'allow_extension'=>1,'extension_step_min'=>15,'extension_price_cents'=>'','reminder_min'=>10,'room_type'=>'massage','is_addon'=>0,'tax_exempt'=>0,'online_bookable'=>1,'sort'=>1,'active'=>1]],
        'categories'=>['label'=>'Service / product categories','model'=>ServiceCategory::class,'perm'=>'services.manage','sample'=>['name'=>'Massage','kind'=>'service','color'=>'#2877a8','sort'=>1,'active'=>1]],
        'staff'=>['label'=>'Staff / therapists','model'=>Staff::class,'perm'=>'staff.manage','sample'=>['name'=>'Jane Example','email'=>'jane@example.com','phone'=>'+254700000000','role'=>'therapist','is_therapist'=>1,'bookable_online'=>1,'service_commission_rate'=>10,'product_commission_rate'=>5,'active'=>1]],
        'rooms'=>['label'=>'Rooms','model'=>Room::class,'perm'=>'services.manage','sample'=>['name'=>'Massage Room 1','code'=>'M1','type'=>'massage','section_id'=>1,'capacity'=>1,'active'=>1]],
        'sections'=>['label'=>'Sections','model'=>Section::class,'perm'=>'services.manage','sample'=>['name'=>'Spa Floor','code'=>'SPA','sort'=>1,'active'=>1]],
        'products'=>['label'=>'Products','model'=>Product::class,'perm'=>'inventory.manage','sample'=>['name'=>'Massage Oil 250ml','code'=>'OIL250','category_id'=>2,'supplier_id'=>1,'cost_cents'=>900,'price_cents'=>1800,'stock_qty'=>20,'barcode'=>'1234567890123','active'=>1]],
        'suppliers'=>['label'=>'Suppliers','model'=>Supplier::class,'perm'=>'inventory.manage','sample'=>['name'=>'Wellness Supplies Ltd','code'=>'SUP-001','contact_name'=>'Alex Example','email'=>'sales@example.com','phone'=>'+254700000000','address'=>'Nairobi, Kenya','active'=>1]],
        'customers'=>['label'=>'Customers','model'=>Customer::class,'perm'=>'customers.manage','sample'=>['first_name'=>'Mary','last_name'=>'Example','phone'=>'+254700000000','email'=>'mary@example.com','gender'=>'female','notes'=>'Prefers afternoon appointments']],
        'commissions'=>['label'=>'Staff commission defaults','model'=>Staff::class,'perm'=>'payroll.manage','sample'=>['email'=>'jane@example.com','service_commission_rate'=>10,'product_commission_rate'=>5]],
    ];
    public function index(){return view('admin.bulk-data',['sets'=>$this->sets]);}
    public function template(string $type){$set=$this->getSet($type);$headers=array_keys($set['sample']);$sample=array_values($set['sample']);$csv=implode(',',array_map([$this,'csv'], $headers))."\r\n".implode(',',array_map([$this,'csv'],$sample))."\r\n";return response($csv,200,['Content-Type'=>'text/csv; charset=UTF-8','Content-Disposition'=>'attachment; filename="mensaspa-'.$type.'-import-template.csv"']);}
    public function export(string $type){$set=$this->getSet($type);$model=$set['model'];$headers=array_keys($set['sample']);$rows=$model::query()->get();$csv=implode(',',array_map([$this,'csv'],$headers))."\r\n";foreach($rows as $row){$csv.=implode(',',array_map(fn($h)=>$this->csv($row->{$h}??''),$headers))."\r\n";}return response($csv,200,['Content-Type'=>'text/csv; charset=UTF-8','Content-Disposition'=>'attachment; filename="mensaspa-'.$type.'-export.csv"']);}
    public function import(Request $request,string $type){$set=$this->getSet($type);$request->validate(['file'=>'required|file|mimes:csv,txt|max:10240']);$path=$request->file('file')->getRealPath();$fp=fopen($path,'r');$headers=fgetcsv($fp);if(!$headers){fclose($fp);return back()->withErrors(['file'=>'CSV file is empty.']);}$headers=array_map(fn($h)=>trim((string)$h),$headers);$allowed=array_keys($set['sample']);$unknown=array_diff($headers,$allowed);if($unknown){fclose($fp);return back()->withErrors(['file'=>'Unknown columns: '.implode(', ',$unknown).'. Use the downloadable template.']);}$count=0;$failed=[];$model=$set['model'];$table=(new $model)->getTable();DB::beginTransaction();try{while(($row=fgetcsv($fp))!==false){if(!array_filter($row,fn($v)=>trim((string)$v)!==''))continue;$data=[];foreach($headers as $i=>$h){$v=$row[$i]??null;if($v!==null&&trim((string)$v)!=='')$data[$h]=$v;}$data=array_intersect_key($data,array_flip($allowed));if($type==='commissions'){ $staff=Staff::where('email',$data['email']??'')->first();if(!$staff)throw new \RuntimeException('Staff email not found: '.($data['email']??'(blank)'));$staff->fill(array_intersect_key($data,array_flip(['service_commission_rate','product_commission_rate'])))->save();$count++;continue;}
                foreach($data as $k=>$v){if(in_array($k,['active','is_therapist','bookable_online','is_timed','allow_extension','is_addon','tax_exempt','online_bookable'],true))$data[$k]=filter_var($v,FILTER_VALIDATE_BOOLEAN)?1:0;}
                // Never import credentials or internal identifiers; create rows only, no destructive update behavior.
                $cols=Schema::getColumnListing($table);$data=array_intersect_key($data,array_flip($cols));unset($data['id'],$data['created_at'],$data['updated_at'],$data['deleted_at'],$data['password'],$data['pin_index'],$data['remember_token']);if($type==='staff'){$data['password']=Str::random(48);$data['role']=$data['role']??'therapist';}
                $model::create($data);$count++;}DB::commit();}catch(\Throwable $e){DB::rollBack();$failed[]=$e->getMessage();}finally{fclose($fp);}if($failed)return back()->withErrors(['file'=>'Import cancelled; no rows saved. '.$failed[0]]);return back()->with('status',"Import complete: {$count} row(s) added/updated. Please review the list.");}
    private function getSet(string $type):array{abort_unless(isset($this->sets[$type]),404);return $this->sets[$type];}
    private function csv($value):string{$s=(string)$value;return '"'.str_replace('"','""',$s).'"';}
}
