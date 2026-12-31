@extends('layouts.admin')
@section('heading','Bulk Data Import & Export')
@section('content')
<div style="max-width:1200px;display:grid;gap:16px">
<section class="pcard"><h3>Import your existing setup</h3><p class="muted">Download the CSV template for each data type. Each template includes a filled sample row to show the expected format. Replace the sample with your own data, keep the header row unchanged, and upload. Imports add records; they do not delete existing data. Export first if you want a backup.</p>
@if(session('status'))<div class="alert success">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert danger">{{ $errors->first() }}</div>@endif
<div style="overflow:auto"><table class="table"><thead><tr><th>Data</th><th>Template with sample</th><th>Export existing</th><th>Upload CSV</th></tr></thead><tbody>
@foreach($sets as $type=>$set)<tr><td><b>{{ $set['label'] }}</b><br><small>{{ $type }}</small></td><td><a class="btn" href="{{ route('admin.bulk-data.template',$type) }}">Download template</a></td><td><a class="btn" href="{{ route('admin.bulk-data.export',$type) }}">Export CSV</a></td><td><form method="post" enctype="multipart/form-data" action="{{ route('admin.bulk-data.import',$type) }}" style="display:flex;gap:8px;align-items:center">@csrf<input type="file" name="file" accept=".csv,text/csv" required><button class="btn primary">Import</button></form></td></tr>@endforeach
</tbody></table></div></section>
<section class="pcard"><h3>Important import guidance</h3><ul><li>Use UTF-8 CSV and leave the first/header row unchanged.</li><li>Prices and costs are entered in cents in columns ending in <code>_cents</code> (KES 100.00 = 10000 cents).</li><li>Boolean values use 1/0 or true/false.</li><li>Relation fields such as <code>category_id</code>, <code>section_id</code>, and <code>supplier_id</code> expect existing numeric database IDs. Import categories/sections/suppliers first, then services/products/rooms.</li><li>Staff CSV creates staff records with a random initial password; assign a secure password/PIN from Staff management before enabling login. Never include passwords or PINs in bulk files.</li><li>Commission template updates the service/product commission defaults for staff matched by email.</li><li>Import is transactional: if a row fails, the batch rolls back and shows an error. Check required fields and duplicates before retrying.</li></ul></section>
</div>
@endsection
