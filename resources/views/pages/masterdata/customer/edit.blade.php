{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Edit Customer')

{{-- vendor styles --}}
@section('vendor-style')
<link rel="stylesheet" type="text/css" href="{{asset('vendors/flag-icon/css/flag-icon.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/data-tables/css/jquery.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css"
  href="{{asset('vendors/data-tables/extensions/Responsive/css/responsive.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/data-tables/css/select.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/sweetalert/sweetalert.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/select2/select2.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/select2/select2-materialize.css')}}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

@endsection

{{-- page style --}}
@section('page-style')
<link rel="stylesheet" type="text/css" href="{{asset('css/pages/data-tables.css')}}">

<style>
.text-wrap{
  white-space:normal;
}
.width-200{
  width:200px;
}

.layanan{
  display:inline; 
  margin-left:5px; 
  border:1px solid grey; 
  padding:5px 5px 2px; 
  border-radius:4px
}
.layanan sup{
  cursor:pointer;
}
.layanan-item{
  display: flex; 
  flex: 1 1 auto !important;
}

.layanan-item.text-danger{
  cursor:pointer;
}
.text-danger{
  color:red;
}

.select2-selection select2-selection--single{
  border-bottom:0px !important;
  border:none !important;
}
#dlist{
  margin-bottom:0;
  border-bottom:1px solid black;
}
#dlist li{
  list-style-type: none;
    border-top: 1px solid grey;
    border-left: 1px solid grey;
    border-right: 1px solid grey;
    padding: 1rem;
}

#dlist .list-data {
  margin:5px auto;
}

.list-data span{
  line-height:25px;
}

#row_harga{
  margin-top:10px;
}

span {
  line-height:25px;
  height:25px;
}

.select2-container--default .select2-selection--single{
  height:25px !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered{
  line-height:25px;
}

.hapus{
  color:white;
  display:flow;
}
.avatar-status{
  vertical-align:middle !important;
}

input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

input[type=number] {
  -moz-appearance: textfield;
}
</style>
@endsection


{{-- page content --}}
@section('content')
<div class="section section-data-tables">

  <!-- Page Length Options -->
  <div class="row">
    <div class="col s12">
      <div class="card animate fadeUp">
        <div class="card-content">
          <div class="row">
            <div class="col s6">
              <h4 class="card-title">Edit Customer</h4>
            

          </div>


          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
                  <form class="formValidate" id="formValidate" action="{{route('customer.put',$customer->id)}}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                      <input class="validate" id="customer_id" name="customer_id" type="hidden" value="{{$customer->id}}" readonly>
                      <div class="input-field col s12 m12">
                        <label for="cust_id">Customer ID*</label>
                        <input class="validate" id="cust_id" name="cust_id" type="text" value="{{$customer->cust_id}}" readonly>
                      </div>
                      <div class="input-field col s12 m12">
                        <label for="no_identitas">No Identitas*</label>
                        <input class="validate" id="no_identitas" name="no_identitas" type="text" value="{{$customer->getRawOriginal('no_identitas')}}">
                      </div>

                      <div class="input-field col s12 m12">
                        <label for="nama">Nama*</label>
                        <input class="validate" id="nama" name="nama" type="text" value="{{$customer->nama}}">
                      </div>

                      <div class="input-field col s12 m12">
                        <label for="alias">Alias*</label>
                        <input class="validate" id="alias" name="alias" type="text" value="{{$customer->alias}}">
                      </div>

                      <div class="input-field col s12 m12">
                        <label for="alamat">Alamat*</label>
                        <input class="validate" id="alamat" name="alamat" type="text" value="{{$customer->alamat}}">
                      </div>

                      <div class="input-field col s12 m12">
                        <label for="hp">HP*</label>
                        <input class="validate" id="hp" name="hp" type="text" value="{{$customer->hp}}">
                      </div>

                      <div id="list_layanan" class="col s12 m12 s12 mt-2" >
                      <label for="layanan">Layanan*</label>
                      
                        <ul id="dlist" class="list-group">
                          @php
                          $layid="";
                          $langganan_id="";
                          $harga="";
                          $x=0;
                          $total=0;
                          $pjk="";
                          $harga_pjk="";
                          $nama_layanan="";
                          $status="";
                          $oldusername="";
                          $oldpassword="";
                          $username="";
                          $password="";
                          $ip_address="";
                          
                          if(count($langganan)>0){
                          @endphp
                          @foreach ($langganan as $data)
                            @php
                               $layid.=$data->layid;
                               $langganan_id.=$data->langganan_id;
                               $pjk.=$data->pajak;
                               $harga.=$data->harga;
                               $harga_pjk.=$data->harga_pajak;
                               $nama_layanan.=$data->nama;
                               $status.=$data->status;
                                
                               $oldusername.=$data->username;
                               $oldpassword.=$data->password;
                               $username.=$data->username;
                               $password.=$data->password;
                               
                               $ip_address.=$data->ip_address;
                               if($x<count($langganan)-1){
                                $layid.=",";
                                $langganan_id.=",";
                                $harga.=",";
                                $pjk.=",";
                                $harga_pjk.=",";
                                $nama_layanan.=",";
                                $status.=",";
                                
                                $password.=",";
                                $username.=",";
                                $oldusername.=",";
                                $oldpassword.=",";
                                
                                $ip_address.=",";
                               }
                               
                            @endphp
                            <li class="list-group-item">
                              <div class="row" style="justify-content:center;">
                                <div class="col m12 s12 list-data">
                                 
                                    <label >Nama Layanan*</label>
                                    <!-- <input type="text" readonly class="col m12 s12 list-data layanan-nama" value="{{$data->nama}}"></input> -->
                                    <select class="col m12 s12 list-data layanan-nama" onchange=cloneChange(this,{{$x}}) placeholder="Cari layanan" required>
                                      <option class="selected" selected value="0">-- Pilih Layanan --</option>
                                      @foreach ($layanan as $key)
                                       <option value="{{$key->id}}" @php if($key->id == $data->layid) echo 'selected'; @endphp>{{$key->nama}}</option>
                                       @endforeach
                                    </select>
                                </div>
                                <div class="col m12 s12 list-data">
                                    <label >Status*</label>
                                      <div class="browser-default aktif" style="border-bottom: 1px solid #9e9e9e">
                                        {{$data->status==0?"Offline":"Online"}}
                                      </div>
                                </div>

       
                                    
                                  <div class="input-field col m12 s12 list-data divuser" style="{{strpos($data->nama, 'HOTSPOT')!==false && strpos($data->nama, 'BINDING')==false?'display:block':'display:none'}}">
                                    <label style="display:contents;">Username</label>
                                    <input class="validate username"  autocomplete="off" type="text" onkeyup="setUsername();" value="{{$data->username}}">
                                  </div>
  
                                  <div class="input-field col m12 s12 list-data divpass" style="{{strpos($data->nama, 'HOTSPOT')!==false && strpos($data->nama, 'BINDING')==false?'display:block':'display:none'}}">
                                    <label>Password</label>
                                    <input class="validate password" type="text" onkeyup="setPassword();" value="{{$data->password}}">
                                    
                                  </div> 
                               
                                  
                                <div class="col m12 s12 list-data" style="{{strpos($data->nama, 'FTTH')!==false?'display:block':'display:none'}}">
                                  <label>IP Address (Optional)</label>
                                  <input class="validate ip" type="text" value="{{$data->ip_address}}" onkeyup="setIp();">
                                </div>
                                
                                <div class="col m12 s12 list-data"> 
                                    <label >Harga*</label>
                                     <input type="number" class="col m12 s12 list-data tarif_layanan"  onkeyup="setHarga()" onclick="this.select()" value="{{$data->harga}}"/>                                   
                                      @php
                                        $total += $data->harga + $data->harga_pajak;
                                      @endphp
                                </div>
                                  
                                  <!-- <div class="col m12 s12" style="display:block;"></div> -->
                                <div class="col m12 s12 list-data">
                                  <label >Pajak*</label>
                                    <select class="browser-default pajak" nomor="{{$x}}" onchange="setPajak(this);" placeholder="Cari pajak" required>
                                      <option value="0" {{$data->pajak==0?"selected":""}}>Tidak</option>
                                      <option value="1" {{$data->pajak==1?"selected":""}}>Ya</option>
                                    </select>
                                </div>
                                <div class="input-field col s12 m12 nominal" id="nominal_pajak_field">
                                  <label style="display:contents;">Nominal Pajak*</label>
                                   
                                      <input  type="number" class="col m12 s12 nominal_pajak" {{$data->pajak==0?"readonly":""}} style="float:left" onkeyup="setNominal();" value="{{$data->pajak==0?0:$data->harga_pajak}}" placeholder="0">
                                                                     
                                </div>
                              </div>
                              
                              <div class="btn btn-danger fa fa-trash text-danger hapus" data-id="{{$data->layid}}" data-langganan_id="{{$data->langganan_id}}"  data-nama_layanan="{{$data->nama}}"  data-harga="{{$data->harga}}" data-status="{{$data->status}}" data-pajak="{{$data->pajak}}" data-harga_pajak="{{$data->harga_pajak}}" onclick="remove(this)" style="cursor: pointer;"></div>
                            </li>
                            @php
                              $x++;
                            @endphp
                          @endforeach
                          @php
                              }
                          @endphp
                        </ul>
                      </div>
                      <div class="input-field col m12 s12" style="margin-top: 0px;">
                        <!-- <label for="harga">Harga*</label> -->
                        <div id="row_harga" class="row">
                          <div class="col m10 s8" style="text-align:end; color:black; font-weight:900">Total: </div>
                          <div class="col m2 s4" id="total" style="color:black; font-weight:900">Rp. @php echo $total; @endphp</div>
                          <div class="col col m2"></div>
                          <div class="col m1 s1"></div>
                        </div>
                      </div>
                      
                      <div class="col m12 s12">
                        <div id="add-layanan" class="btn" style="margin:0 0 15px 10px; cursor:pointer; background-color:#3f51b5;"><div class="fa fa-plus"></div> Layanan</div>
                        <input type="hidden" id="layanan_id" name="layanan_id" value="{{$layid}}"/>
                        <input type="hidden" id="langganan_id" name="langganan_id" value="{{$langganan_id}}"/>
                        <input type="hidden" id="nama_layanan" name="nama_layanan" value="{{$nama_layanan}}"/>
                        <input type="hidden" id="status" name="status" value="{{$status}}"/>
                        <input type="hidden" id="harga" name="harga" value="{{$harga}}"/>
                        <input type="hidden" id="pajak" name="pajak" value="{{$pjk}}"/>
                        <input type="hidden" id="harga_pajak" name="harga_pajak" value="{{$harga_pjk}}"/>
                        <input type="hidden" id="oldusername" name="oldusername" value="{{$oldusername}}"/>
                        <input type="hidden" id="oldpassword" name="oldpassword" value="{{$oldpassword}}"/>
                        <input type="hidden" id="username" name="username" value="{{$username}}"/>
                        <input type="hidden" id="password" name="password" value="{{$password}}"/>
                        <input type="hidden" id="ip_address" name="ip_address" value="{{$ip_address}}"/>
                      </div>

                      <div class="col m12 s12" id="divlayanan" style="display:none">
                        <div class="input-field layanan-add" >
                          <label for="layanan" style="display:contents">Layanan*</label>
                          <select class="" name="layanan" id="layanan" placeholder="Cari layanan" required>
                            <option class="selected" selected value="0">-- Pilih Layanan --</option>
                          @foreach ($layanan as $key)
                            <option value="{{$key->id}}">{{$key->nama}}</option>
                          @endforeach
                          </select>
                        </div>
                      </div>
                      
                      <div class="input-field col m12 s12" id="username_field" style="display:none;">
                        <label for="user">Username</label>
                        <input class="validate" id="user" name="user" required autocomplete="off" type="text" value="">
                      </div>

                      <div class="input-field col m12 s12"  id="password_field" style="display:none;" >
                        <label for="upass">Password</label>
                        <input class="validate" id="upass" name="upass" required type="text" value="">
                      </div> 

                      <div id="ip_address_field" class=" col m12 s12" style="display:none;" >
                        <label for="alamat">IP Address (Optional)</label>
                        <input class="validate" id="uip" name="uip" type="text" value="">
                      </div>
                      
                      <div id="add_harga_field" class=" col m12 s12" style="display:none;" >
                      <label for="add_harga" class="m12 s12" style="display: block;padding-top: 20px;">Harga*</label>
                        <div class="col m1 s1" style="float:left;height: 45px;line-height: 40px;padding-right: 30px;padding-left: 0;">Rp.</div>
                        <div style="overflow:hidden;margin-right:10px;">
                          <input id="add_harga" class="col m12 s12" style="float:left" onclick="this.select()" type="number"  value="0" placeholder="0">
                        </div>
                      </div>

                      <div id="add_pajak_field" class=" col m12 s12" style="display:none;" >
                        <label for='add_pajak'>Pajak*</label>
                        <select id="add_pajak" class="browser-default" placeholder="Cari pajak" required>
                          <option value="0" selected>Tidak</option>
                          <option value="1">Ya</option>
                        </select>
                      </div>
                      <div id="add_nominal_field" class=" col m12 s12" style="display:none;" >
                      <label for="add_nominal" class="m12 s12" style="display: block;padding-top: 20px;">Nominal*</label>
                        <div class="col m1 s1" style="float:left;height: 45px;line-height: 40px;padding-right: 30px;padding-left: 0;">Rp.</div>
                        <div style="overflow:hidden;margin-right:10px;">
                          <input id="add_nominal" class="col m12 s12" readonly style="float:left" type="number"  value="0" onclick="this.select()" onfocus="this.select()" placeholder="0">
                        </div>
                      </div>
                      <div id="add-item" class="col m12 s12" style="display: none; justify-content: center;">
                        <div id="btn-add" data-url="{{ route('customer.cekdata', '') }}" class="btn btn-primary btn-small" disabled>Tambah Layanan</div>
                      </div>
			                
			 
                      <div class="input-field col s12">
                        <button id="tambah-button" class="btn waves-effect waves-light right" type="submit" name="action" disabled="true">Submit
                          <i class="material-icons right">send</i>
                        </button>
                      </div>
                    </div>
                  </form>
                  <div class="card-panel" style="margin-top:24px; border-left:4px solid #3f51b5;">
                    <h5>Harga Khusus per Langganan</h5>
                    <p>Ubah harga dasar individual tanpa mengganti paket, pajak, atau invoice sebelumnya.</p>
                    @foreach ($langganan as $item)
                      <form method="POST" action="{{ route('customer.harga-khusus', $item->langganan_id) }}" style="padding:12px 0; border-top:1px solid #ddd;">
                        @csrf
                        <strong>{{ $item->nama }} &mdash; Langganan #{{ $item->langganan_id }}</strong>
                        <div class="row">
                          <div class="input-field col s12 m4">
                            <label class="active" for="harga_khusus_{{ $item->langganan_id }}">Harga dasar khusus (Rp)</label>
                            <input type="number" min="1" max="1000000000" step="1" required
                              id="harga_khusus_{{ $item->langganan_id }}" name="harga_khusus"
                              value="{{ $item->harga }}">
                          </div>
                          <div class="input-field col s12 m5">
                            <label class="active" for="alasan_{{ $item->langganan_id }}">Alasan perubahan</label>
                            <input type="text" required minlength="3" maxlength="255"
                              id="alasan_{{ $item->langganan_id }}" name="alasan"
                              placeholder="Contoh: Kesepakatan kontrak">
                          </div>
                          <div class="col s12 m3" style="padding-top:17px;">
                            <button type="submit" class="btn indigo">Simpan Harga</button>
                          </div>
                        </div>
                        <small>Pajak tetap Rp{{ number_format($item->harga_pajak, 0, ',', '.') }}. Harga dasar sebelumnya Rp{{ number_format($item->harga, 0, ',', '.') }}.</small>
                      </form>
                    @endforeach
                  </div>
                  <p style="height:300px; display:block;"></p>
                </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Scroll - vertical, dynamic height -->

</div>


<form id="form_delete" action="{{route('permission.delete')}}" method="post">
  @csrf
  @method('DELETE')
<input id="permission_delete_id" type="hidden" name="id" value="">
</form>
@endsection

{{-- vendor scripts --}}
@section('vendor-script')
<script src="{{asset('vendors/data-tables/js/jquery.dataTables.min.js')}}"></script>
<script src="{{asset('vendors/data-tables/extensions/Responsive/js/dataTables.responsive.min.js')}}"></script>
<script src="{{asset('vendors/data-tables/js/dataTables.select.min.js')}}"></script>
<script src="{{asset('vendors/jquery-validation/jquery.validate.min.js')}}"></script>
<script src="{{asset('vendors/sweetalert/sweetalert.min.js')}}"></script>
<script src="{{asset('vendors/select2/select2.full.min.js')}}"></script>
@endsection

{{-- page script --}}
@section('page-script')
<script src="{{asset('js/scripts/data-tables.js')}}"></script>
<script src="{{asset('js/scripts/advance-ui-modals.js')}}"></script>
<script src="{{asset('js/scripts/form-select2.js')}}"></script>
<script>
  
  $('input').keyup(function() {
    setSaveBtnEnable();
  });
  $('select').change(function() {
    setSaveBtnEnable();
  });

  function setSaveBtnEnable() {
    document.getElementById("tambah-button").removeAttribute('disabled');
  }
  $('#layanan').on('change', function() { 
    document.getElementById("user").value="";
    document.getElementById("upass").value="";
    document.getElementById("uip").value="";
    document.getElementById("add_harga").value="0";
    document.getElementById("add_nominal").value="0";
    document.getElementById("add_pajak").selectedIndex="0";

    if($('#layanan :selected').val()==0){
      $('#add_harga_field').hide();
      $('#add_pajak_field').hide();
      $('#add_nominal_field').hide();
      $('#username_field').hide();
      $('#password_field').hide();
      $('#ip_address_field').hide();
      $('#btn-add').attr("disabled",true);
    }
    else{
      setLayanan();
      $('#btn-add').attr("disabled",false);
    }
  });

$('#add-layanan').on('click', function(){
  let element = document.getElementById('layanan');
  // element.value = 0;
  
  nominal = document.getElementById('add_nominal');
  nominal.setAttribute('readonly', true);
    
  $('#btn-add').attr("readonly",true);
  $('#add-item').css("display","flex");
  $('#add-item').show();
  $('#divlayanan').show();
  $('#add-layanan').hide();
  
});

$('#btn-add').on('click',function(){
  if($('#layanan :selected').val()==0){
    alert('Silakan pilih layanan terlebih dahulu'); 
    return;
  }
  if(!$('#layanan :selected').text().includes("BINDING")){
    let namalayanan = $('#nama_layanan').val();
    if(namalayanan.search($('#layanan :selected').text()) > -1){
      alert('Tidak dapat mendaftarkan layanan yang sama: \n'+$('#layanan :selected').text());
      return;
    }
  }
      
  let customer_id=document.getElementById("customer_id").value;
  let username=document.getElementById("user").value;
  let layanan=$('#layanan :selected').val();
  let data = 
  {
      "customer_id": customer_id,
      "username": username,
      "layanan": layanan,
  };
  
  if( ($('#layanan :selected').text().includes("HOTSPOT")) && (!$('#layanan :selected').text().includes("BINDING")) ){
    let password=document.getElementById("upass").value;
    if(username =="" || password == ""){
      alert("Username and password harus diisi.");
    }
  }

  let url=document.getElementById('btn-add').getAttribute('data-url')+"/"+JSON.stringify(data);
  $.get(url, function(respon, status){
    if(respon == ""){
      addLayanan();
    }else{
      alert(respon);
    }
  });


  
  document.getElementById("tambah-button").removeAttribute("disabled");
});

function addLayanan(){
  const li=document.createElement('li');
  const div0=document.createElement('div');
  const div1=document.createElement('div');
  const div2=document.createElement('div');
  const div3=document.createElement('div');
  const div4=document.createElement('div');
  const div5=document.createElement('div');
  const div6=document.createElement('div');
  const div7=document.createElement('div');
  const div8=document.createElement('div');
  const div9=document.createElement('div');
  const il=document.createElement('input');
  const ih=document.createElement('input');
  const inn=document.createElement('input');
  const select_pajak=document.createElement('select');
  const label_layanan=document.createElement('label');
  const label_pajak=document.createElement('label');
  const label_harga=document.createElement('label');
  const label_nominal=document.createElement('label');

  // Username
    const divuser=document.createElement('div');
    const label_user=document.createElement('label');
    const in_user=document.createElement('input');
    divuser.setAttribute('class','input-field col m12 s12 list-data divuser')
    label_user.setAttribute('style','display:contents');
    label_user.innerHTML = 'Username';
    
    // Password
    const divpass=document.createElement('div');
    const label_pass=document.createElement('label');
    const in_pass=document.createElement('input');
    divpass.setAttribute('class','input-field col m12 s12 list-data divpass')
    label_pass.setAttribute('style','display:contents');
    label_pass.innerHTML = 'Password';
    
    in_pass.setAttribute('class','validate password');
    in_user.setAttribute('class','validate username');
    in_user.setAttribute('name','username');
    in_user.setAttribute('autocomplete','off');
    in_user.setAttribute('type','text');
    in_user.setAttribute('onkeyup','setUsername()');
    in_user.value=document.getElementById('user').value;
    divuser.appendChild(label_user);
    divuser.appendChild(in_user);
  
    in_pass.setAttribute('name','password');
    in_pass.setAttribute('type','text');
    in_pass.setAttribute('onkeyup','setPassword()');
    in_pass.value = document.getElementById('upass').value;
    divpass.appendChild(label_pass);
    divpass.appendChild(in_pass);
      
    if($('#layanan :selected').text().includes("HOTSPOT") && $('#layanan :selected').text().includes("BINDING")){
      divuser.setAttribute('style','display:none');
      divpass.setAttribute('style','display:none');
    }
    // ip address
    const divip=document.createElement('div');
    const label_ip=document.createElement('label');
    const in_ip=document.createElement('input');
    divip.setAttribute('class','col m12 s12 list-data')
    label_ip.setAttribute('style','display:contents');
    label_ip.innerHTML = 'Ip Address (Optional)';
    in_ip.setAttribute('class','validate ip');
    in_ip.setAttribute('name','ip_address');
    in_ip.setAttribute('type','text');
    in_ip.setAttribute('onkeyup','setIp()');
    in_ip.setAttribute('value',document.getElementById('uip').value);
    divip.appendChild(label_ip);
    divip.appendChild(in_ip);
  
  il.setAttribute("type","text");
  il.setAttribute("readonly",true);
  il.setAttribute("class","col m12 s12 list-data layanan-nama");
  il.setAttribute("value",$('#layanan :selected').text());
  
  li.classList.add('list-group-item');
  div0.classList.add('row');
  div0.setAttribute("style","justify-content:center");
  // Nama Layanan
  div1.classList.add('col');
  div1.classList.add('m12');
  div1.classList.add('s12');
  div1.classList.add('list-data');
  label_layanan.innerHTML="Nama Layanan*";
  div1.appendChild(label_layanan);
  // div1.appendChild(il);
  const cloning = document.getElementById("layanan").cloneNode(true);
  var x=document.getElementsByClassName('layanan-nama').length-1;
  cloning.removeAttribute('id');
  cloning.classList.add('layanan-nama');
  cloning.selectedIndex = document.getElementById("layanan").selectedIndex;
  cloning.setAttribute('onchange','cloneChange(this,x)');
  div1.appendChild(cloning);
  cloning.style.display='block';
  // Harga
  div2.classList.add('col');
  div2.classList.add('m12');
  div2.classList.add('s12');
  div2.classList.add('list-data');
  ih.setAttribute("type","number");
  ih.setAttribute("onkeyup","setHarga()");
  ih.setAttribute("onclick","this.select()");
  ih.setAttribute("class","col m12 s12 list-data tarif_layanan");
  ih.setAttribute("value",document.getElementById('add_harga').value);

  
  label_harga.innerHTML="Harga*";
  div2.appendChild(label_harga);
  div2.appendChild(ih);
  // +
  div3.classList.add('col');
  div3.classList.add('m12');
  div3.classList.add('s12');
  div3.classList.add('list-data');
  div3.innerHTML='<label>Status*</label><div class="browser-default aktif" style="height: 2rem;">Offline</div>';
 
  // Pajak
  pjx=document.getElementsByClassName('pajak');
  pjklen = pjx.length;
  div4.classList.add('col');
  div4.classList.add('m12');
  div4.classList.add('s12');
  div4.classList.add('list-data');
  label_pajak.innerHTML="Pajak*";
  select_pajak.setAttribute("class","browser-default pajak");
  select_pajak.setAttribute("nomor",pjklen);
  select_pajak.setAttribute("onchange","setPajak(this)");
  select_pajak.setAttribute("placeholder","Cari Pajak");
  select_pajak.setAttribute("required","required");
  var arr=['Tidak', 'Ya'];
  for (var i = 0; i < arr.length; i++) {
    var option = document.createElement("option");
    option.value = i;
    option.text = arr[i];
    if(i == $('#add_pajak :selected').val()){
      option.setAttribute("selected","selected");
    }
    select_pajak.appendChild(option);
  }
  select_pajak.value=$('#add_pajak :selected').val();
  div4.appendChild(label_pajak);
  div4.appendChild(select_pajak);
  
  div5.classList.add("col");
  div5.classList.add("m12");
  div5.classList.add("s12");
  
  inn.setAttribute("type","number");
  inn.setAttribute("class","col m12 s12 nominal_pajak");
  inn.setAttribute("value", $("#add_nominal").val());
  if(select_pajak.value == 0){
    inn.setAttribute("readonly",true);
  }
  inn.setAttribute("placeholder","0");
  inn.setAttribute("onkeyup","setNominal();");
  inn.setAttribute("onclick","this.select()");
  
  label_nominal.innerHTML="Nominal Pajak*";
  label_nominal.setAttribute("style","display:contents");

  let divo = document.createElement("div");
  divo.setAttribute("style", "overflow:hidden; margin-right:10px;");
  divo.appendChild(inn);
  
  div5.appendChild(label_nominal);
  div5.appendChild(divo);

  div6.classList.add('btn');
  div6.classList.add('btn-danger');
  div6.classList.add('fa');
  div6.classList.add('fa-trash');
  div6.classList.add('text-danger');
  div6.classList.add('hapus');
  div6.setAttribute("data-id",$('#layanan :selected').val());
  div6.setAttribute("data-harga",document.getElementById('add_harga').value);
  div6.setAttribute("data-status","0");
  div6.setAttribute("data-pajak",$('#add_pajak :selected').val());
  div6.setAttribute("data-harga_pajak",$('#add_nominal').val());
  div6.setAttribute("onclick","remove(this)");
  div6.style.cursor='pointer'; 

  div0.appendChild(div1);
  div0.appendChild(div2);
  div0.appendChild(div3);
  div0.appendChild(div4);
  div0.appendChild(div5);
  div0.appendChild(divuser);
  div0.appendChild(divpass);
  div0.appendChild(divip);
  li.appendChild(div0);
  li.appendChild(div6);
  document.getElementById('dlist').appendChild(li);

  let row_harga = document.getElementById('row_harga');
  let total = document.getElementById('total');
  row_harga.style.display="block";
  let num=""; 
  if(total.innerHTML !==""){
    num = total.innerHTML.split(" ")[1];
  }

  let layanan_id = document.getElementById('layanan_id');
  let array=[]; 
  if(layanan_id.value!=""){
    array= layanan_id.value.split(",");
  }
  array.push($('#layanan :selected').val());
  layanan_id.value= array.toString();

  let nama_layanan = document.getElementById('nama_layanan');
  array=[]; 
  if(nama_layanan.value!=""){
    array= nama_layanan.value.split(",");
  }
  array.push($('#layanan :selected').text());
  nama_layanan.value= array.toString();



  array=[];
  let harga = document.getElementById("harga");
  if(harga.value!=""){
    array=harga.value.split(',');
  }
  array.push(array,document.getElementById('add_harga').value);

  array=[];
  let pajak = document.getElementById("pajak");
  if(pajak.value!=""){
    array=pajak.value.split(',');
  }
  array.push('0');
  pajak.value=array.toString();
  
  
  array=[];
  let harga_pajak = document.getElementById("harga_pajak");
  if(harga_pajak.value!=""){
    array=harga_pajak.value.split(',');
  }
  array.push('0');
  harga_pajak.value=array.toString();
  
  num=num.replace(',','');
  num = parseFloat(num);
  num=Math.round($('#layanan :selected').attr('data-harga')) + num;
  tot = new Intl.NumberFormat("ja-JP", { style: "currency", currency: "IDR" }).format(num);
  tot=tot.toString().replace("IDR","Rp.");
  total.innerHTML = tot;
  
  if((!$('#layanan :selected').text().includes("HOTSPOT")) && (!$('#layanan :selected').text().includes("BINDING"))){
    divuser.setAttribute("style","display:none");  
    divpass.setAttribute("style","display:none");  
  }
  
  if(!$('#layanan :selected').text().includes("FTTH") ){
    divip.setAttribute("style","display:none");  
  }
  
  
  setStatus();
  setNewPajak();
  setNominal();
  setUsername();
  setPassword();
  setIp();
  
  $('#btn-add').attr("readonly", true);
  $('#btn-add').hide();
  $('#add-layanan').show();
  $('#divlayanan').hide();              
  $('#username_field').hide();
  $('#password_field').hide();             
  $('#ip_address_field').hide();             
  $('#add_harga_field').hide();             
  $('#add_pajak_field').hide();             
  $('#add_nominal_field').hide();             
  // inn.focus();

  // document.getElementById("layanan").selectedIndex = "0";
  document.getElementById("user").value = "";
  document.getElementById("upass").value = "";
  document.getElementById("uip").value = "";
  document.getElementById("add_harga").value = "0";
  document.getElementById("add_pajak").selectedIndex = "0";
  document.getElementById("add_nominal").value = "0";

  
}

function cloneChange(e,x){
  let layanan_id = document.getElementById('layanan_id');
  let arrlayid=[]; 
  if(layanan_id.value!=""){
    arrlayid= layanan_id.value.split(",");
  }
  arrlayid[x]=e.value;
  layanan_id.value= arrlayid.toString();

  let nama_layanan = document.getElementById('nama_layanan');
  arrlayname=[]; 
  if(nama_layanan.value!=""){
    arrlayname= nama_layanan.value.split(",");
  }
  arrlayname[x]=e.options[e.selectedIndex].text;
  
  nama_layanan.value= arrlayname.toString();

  if(e.options[e.selectedIndex].text.includes('HOTSPOT') && !e.options[e.selectedIndex].text.includes('BINDING')){
    let olduser = document.getElementById('oldusername');
    let oldpass = document.getElementById('oldpassword');
    let arrolduser = [];
    let arroldpass = [];
    if(olduser.value !='')
    {
      arrolduser=olduser.value.split(',');
      arroldpass=oldpass.value.split(',');
      document.getElementsByClassName('username')[x].value=arrolduser[x];
      document.getElementsByClassName('password')[x].value=arroldpass[x];
    }
    document.getElementsByClassName('divuser')[x].style.display='block';
    document.getElementsByClassName('divpass')[x].style.display='block';
  }else{
    document.getElementsByClassName('divuser')[x].style.display='none';
    document.getElementsByClassName('divpass')[x].style.display='none';
    document.getElementsByClassName('username')[x].value='';
    document.getElementsByClassName('password')[x].value='';
  }
  
  // if(!e.options[e.selectedIndex].text.includes('HOTSPOT')){
  // }

  let user = document.getElementById('username');
  arruser= []; 
  if(user.value!=""){
    arruser= user.value.split(",");
  }
  arruser[x]=document.getElementsByClassName('username')[x].value;
  user.value= arruser.toString();
  
  let pass = document.getElementById('password');
  arrpass= []; 
  if(pass.value!=""){
    arrpass= pass.value.split(",");
  }
  arrpass[x]=document.getElementsByClassName('password')[x].value;
  pass.value= arrpass.toString();

  console.log(layanan_id.value);
  console.log(nama_layanan.value);
}

function remove(e){
  let layanan=$('#layanan_id').val();
  let layid=e.getAttribute('data-id');
  array=layanan.split(",");
  index = array.indexOf(layid);
  if (index > -1) { // only splice array when item is found
    array.splice(index, 1); // 2nd parameter means remove one item only
  }
  $('#layanan_id').val(array.toString());
  
  let langganan=$('#langganan_id').val();
  let langid=e.getAttribute('data-langganan_id');
  array=langganan.split(",");
  index = array.indexOf(langid);
  if (index > -1) { // only splice array when item is found
    array.splice(index, 1); // 2nd parameter means remove one item only
  }
  
  $('#langganan_id').val(array.toString());
  
  let nama_layanan=$('#nama_layanan').val();
  let nanan=e.getAttribute('data-nama_layanan');
  array=nama_layanan.split(",");
  index = array.indexOf(nanan);
  if (index > -1) { // only splice array when item is found
    array.splice(index, 1); // 2nd parameter means remove one item only
  }
  
  $('#nama_layanan').val(array.toString());
  
  e.parentNode.parentNode.removeChild(e.parentNode);
  let tarif = e.getAttribute('data-harga');
  let harga =document.getElementById('total');
  let num = harga.innerHTML.split(" ")[1];
  num = num.replace(',','')-parseFloat(tarif);
  num= new Intl.NumberFormat("ja-JP", { style: "currency", currency: "IDR" }).format(num);
  num=num.toString().replace("IDR ","");
  harga.innerHTML = 'Rp.' + num;
  if(num=="0.00"){$('#row_harga').hide();}
  
  // harga.innerHTML=Math.round($('#layanan :selected').attr('data-harga')) + Math.round(num);
  setStatus();
  setNewPajak();
  setNominal();
  setUsername();
  setPassword();
  setIp();
  document.getElementById('tambah-button').removeAttribute('disabled');
}


function setLayanan(){
  var e = document.getElementById("layanan");
  var text = e.options[e.selectedIndex].text;
  let layanan = document.getElementById('nama_layanan');
  let array=[]; 
  let arr_nama=[];
  let nama = document.getElementsByClassName('layanan-nama');
  for(item of nama){
    arr_nama.push(item.value);
  }
  layanan.value= arr_nama.toString();
  
  $('#add_harga_field').show();
  $('#add_pajak_field').show();
  $('#add_nominal_field').show();
	if(text.includes("HOTSPOT") ){
    if($('#layanan :selected').text().includes("BINDING")){
      $('#username_field').hide();
      $('#password_field').hide();
    }else{
      $('#username_field').show();
      $('#password_field').show();
    }
    
    $('#ip_address_field').hide();
    $('#btn-add').show();
    $('#btn-add').attr("readonly", false);
  }
  else if(text.includes("FTTH")){
    $('#ip_address_field').show();
    $('#username_field').hide();
    $('#password_field').hide();
    $('#btn-add').show();
    $('#btn-add').attr("readonly", false);
  }
  else{
    $('#ip_address_field').hide();
    $('#username_field').hide();
    $('#password_field').hide();
    $('#btn-add').show();
    $('#btn-add').attr("readonly", false);
  } 
  
}

function setStatus(){
  let aktif = document.getElementsByClassName('aktif');
  let array=[];
  let status = 0;
  for(let item of aktif){
    if(item.innerHTML.includes("Online")){
      status= 1;
    }else{
      status = 0;
    }
    array.push(status);
  }
  document.getElementById("status").value=array.toString();

}

function setNewPajak(){
  let pajak = document.getElementsByClassName('pajak');
  let array=[];
  for(let item of pajak){
    array.push(item.value);
  }
  document.getElementById("pajak").value=array.toString();
}

function setPajak(e){
  let pajak = document.getElementsByClassName('pajak');
  nmb = e.getAttribute('nomor');
  nominal = document.getElementsByClassName('nominal_pajak');
  
  if(e.value==0){
    nominal[nmb].setAttribute('readonly', true);
    nominal[nmb].value=0;
  }
  else{
    nominal[nmb].removeAttribute('readonly');
    nominal[nmb].value=$('#add_nominal').val()
  }
  setNominal();
  let array=[];
  for(let item of pajak){
    array.push(item.value);
  }
  document.getElementById("pajak").value=array.toString();
}

$('#add_pajak').on('change',function(){
  let nominal= document.getElementById("add_nominal");
  let pajak = $('#add_pajak :selected').val();
  
  if(pajak==0){
    nominal.value=0;
    nominal.setAttribute('readonly', true);
  }
  else{
    nominal.removeAttribute('readonly');
    // nominal.focus();
  }
});

function setNominal(){
  let nominal = document.getElementsByClassName('nominal_pajak');
  let total=0;
  let array=[];
  let val="";
  let num=0;
  for(let item of nominal){
    val = parseFloat(item.value);
    if (item.value.includes("Rp"))
    {
      val=parseFloat(item.value);
    }
          
    array.push(val);
    total += val;
  }
  let tarif = document.getElementsByClassName("tarif_layanan");
  let arr_harga=[];
  for(let data of tarif){
    if(data.value !=""){
      num = data.value;
      num = Math.round(num);
      arr_harga.push(num);
      total += num;
    }
  }
  let harga_total = document.getElementById("total");
  document.getElementById("harga").value=arr_harga.toString();
  document.getElementById("harga_pajak").value=array.toString();
  harga_total.innerHTML="Rp. "+ parseFloat(total);


}


function setHarga(){
  let tarif = document.getElementsByClassName('tarif_layanan');
  let total=0;
  let array=[];
  let val="";
  for(let item of tarif){
    val = parseFloat(item.value);
    array.push(val);
    total += val;
  }
  let pajak = document.getElementsByClassName("nominal_pajak");
  let arr_harga=[];
  let num=0;
  for(let data of pajak){
    if(data.value !=""){
      num = data.value;
      num = Math.round(num);
      arr_harga.push(num);
      
      total += num;
    }
  }
  
  let harga_total = document.getElementById("total");
  document.getElementById("harga").value=array.toString();
  harga_total.innerHTML="Rp. "+ parseFloat(total);


}

function setUsername(){
  let username = document.getElementsByClassName('username');
  let array=[];
  for(let item of username){
    array.push(item.value);
  }
  document.getElementById("username").value=array.toString();
}

// function cekdata(name,){
//   let username = document.getElementsByClassName('username');
//   let array=[];
//   for(let item of username){
//     array.push(item.value);
//   }
//   document.getElementById("username").value=array.toString();
// }

// function cekLayanan(layanan_id){
//   let layanan = document.getElementById('layanan');
//   let array=[];
//   for(let item of username){
//     array.push(item.value);
//   }
//   document.getElementById("username").value=array.toString();
// }

function setPassword(){
  let password = document.getElementsByClassName('password');
  let array=[];
  for(let item of password){
    array.push(item.value);
  }
  document.getElementById("password").value=array.toString();
}

function setIp(){
  let ip_address = document.getElementsByClassName('ip');
  let array=[];
  for(let item of ip_address){
    array.push(item.value);
  }
  document.getElementById("ip_address").value=array.toString();
}


$("#formValidate").validate({
  rules: {
    no_identitas: {
      number:true
    },
    nama:{
        required: true,
      },
      alias:{
          required: true,
        },
    alamat:{
        required: true,
      },
    hp: {
      required: true,
      number: true
    },
    layanan_id:{
      required: true
    },
    layanan: {
      required: true,
    },
    harga: {
        required: true,
        number:true
      },
    pajak: {
        required: true,
      },
    nominal_pajak: {
        number: true,
      },
    },
    //For custom messages
    messages: {
    name:{
      required: "Isikan nama!",
    },

    },
    errorElement : 'div',
    errorPlacement: function(error, element) {
      var placement = $(element).data('error');
      if (placement) {
        $(placement).append(error)
      } else {
    error.insertAfter(element);
    }
  },
  submitHandler: function(form) {
    if(document.getElementById("layanan_id").value !== "") {
      form.submit();
      $("#tambah-button").prop('readonly', true);
      $("#tambah-button").html('Please wait...');
    }else{
      alert("Customer harus berlangganan minimal 1 layanan.");
    }   
  }
});


</script>
@endsection
