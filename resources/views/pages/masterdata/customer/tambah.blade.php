{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Tambah Customer')
 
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
              <h4 class="card-title">Tambah Customer</h4>
            

          </div>


          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
                  <form class="formValidate" id="formValidate" action="{{route('customer.post')}}" method="POST">
                    @csrf
                    @method('POST')
                    <div class="row">
                      <div class="input-field col s12 m12">
                        <label for="no_identitas">No Identitas*</label>
                        <input class="validate" id="no_identitas" name="no_identitas" type="text" value="">
                      </div>

                      <div class="input-field col s12 m12">
                        <label for="nama">Nama*</label>
                        <input class="validate" id="nama" name="nama" type="text" value="">
                      </div>

                      <div class="input-field col s12 m12">
                        <label for="alias">Alias*</label>
                        <input class="validate" id="alias" name="alias" type="text" value="">
                      </div>

                      <div class="input-field col s12 m12">
                        <label for="alamat">Alamat*</label>
                        <input class="validate" id="alamat" name="alamat" type="text" value="">
                      </div>

                      <div class="input-field col s12 m12">
                        <label for="hp">HP*</label>
                        <input class="validate" id="hp" name="hp" type="text" value="">
                      </div>

                      <div id="list_layanan" class="col s12 m12 s12 mt-2" >
                      <label for="layanan">Layanan*</label>
                      
                        <ul id="dlist" class="list-group">
                        </ul>
                      </div>
                      <div class="input-field col m12 s12" style="margin-top: 0px;">
                        <!-- <label for="harga">Harga*</label> -->
                        <div id="row_harga" class="row">
                          <div class="col m10 s8" style="text-align:end; color:black; font-weight:900">Total: </div>
                          <div class="col m2 s4" id="total" style="color:black; font-weight:900">Rp. 0</div>
                          <div class="col col m2"></div>
                          <div class="col m1 s1"></div>
                        </div>
                      </div>
                      
                      <div class="col m12 s12">
                        <div id="add-layanan" class="btn" style="margin:0 0 15px 10px; cursor:pointer; background-color:#3f51b5;"><div class="fa fa-plus"></div> Layanan</div>
                        <input type="hidden" id="layanan_id" name="layanan_id" value=""/>
                        <input type="hidden" id="langganan_id" name="langganan_id" value=""/>
                        <input type="hidden" id="nama_layanan" name="nama_layanan" value=""/>
                        <input type="hidden" id="status" name="status" value=""/>
                        <input type="hidden" id="harga" name="harga" value=""/>
                        <input type="hidden" id="pajak" name="pajak" value=""/>
                        <input type="hidden" id="harga_pajak" name="harga_pajak" value=""/>
                        <input type="hidden" id="username" name="username" value=""/>
                        <input type="hidden" id="password" name="password" value=""/>
                        <input type="hidden" id="ip_address" name="ip_address" value=""/>
                      </div>

                      <div class="col m12 s12" id="divlayanan" style="display:none">
                        <div class="input-field" >
                          <label for="layanan" style="display:contents">Layanan*</label>
                          <select class="" name="layanan" id="layanan" placeholder="Cari layanan" required>
                            <option selected value="0">-- Pilih Layanan--</option>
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
                          <input id="add_nominal" class="col m12 s12" readonly style="float:left" type="number" onclick="this.select()" value="0" placeholder="0">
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
  setLayanan();
  $('#btn-add').attr("disabled",false);
});

$('#add-layanan').on('click', function(){
  document.getElementById("tambah-button").setAttribute("disabled",true);
  let element = document.getElementById('layanan');
  element.value = 0;
  
  nominal = document.getElementById('add_nominal');
  nominal.setAttribute('readonly', true);
    
  $('#btn-add').attr("readonly",true);
  $('#add-item').css("display","flex");
  $('#add-item').show();
  $('#divlayanan').show();
  $('#add-layanan').hide();
});
$('#btn-add').on('click',function(){
  if(!$('#layanan :selected').text().includes("BINDING")){
    let namalayanan = $('#nama_layanan').val();
    if(namalayanan.search($('#layanan :selected').text()) > -1){
      alert('Tidak dapat mendaftarkan layanan yang sama: \n'+$('#layanan :selected').text());
      return;
    }
  }
  document.getElementById("tambah-button").removeAttribute("disabled");
  let username=document.getElementById("user").value;
  let layanan=$('#layanan :selected').val();
  let data = 
  {
      "customer_id": "",
      "username": username,
      "layanan": layanan,
  };
  // console.log(data);
  if( ($('#layanan :selected').text().includes("HOTSPOT")) && (!$('#layanan :selected').text().includes("BINDING")) ){
    let password=document.getElementById("upass").value;
    if(username =="" || password == ""){
      alert("Username and password harus diisi.");
      return;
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
    divuser.setAttribute('class','input-field col m12 s12 list-data')
    label_user.setAttribute('style','display:contents');
    label_user.innerHTML = 'Username';
    
    // Password
    const divpass=document.createElement('div');
    const label_pass=document.createElement('label');
    const in_pass=document.createElement('input');
    divpass.setAttribute('class','input-field col m12 s12 list-data')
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
  div1.appendChild(il);
  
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

  document.getElementById("layanan").value = "0";
  document.getElementById("user").value = "";
  document.getElementById("upass").value = "";
  document.getElementById("uip").value = "";
  document.getElementById("add_harga").value = "0";
  document.getElementById("add_pajak").selectedIndex = "0";
  document.getElementById("add_nominal").value = "0";
}

function remove(e){
  let layanan=$('#layanan_id').val();
  let layid=e.getAttribute('data-id');
  let langganan_id=e.getAttribute('data-langganan_id');
  let tarif = e.getAttribute('data-harga');
  
  e.parentNode.parentNode.removeChild(e.parentNode);
  array=layanan.split(",");
  const index = array.indexOf(layid);
  if (index > -1) { // only splice array when item is found
    array.splice(index, 1); // 2nd parameter means remove one item only
  }
  $('#layanan_id').val(array.toString());

  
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
  // var l = document.getElementById("nama_layanan");
  // var nama=l.value;
  let layanan = document.getElementById('nama_layanan');
  let array=[]; 
  // if(layanan_id.value!=""){
  //   array= layanan.value.split(",");
  // }
  // array.push($('#layanan :selected').text());
  // layanan.value= array.toString();
  
  let arr_nama=[];
  let nama = document.getElementsByClassName('layanan-nama');
  for(item of nama){
    arr_nama.push(item.value);
  }
  layanan.value= arr_nama.toString();
  console.log(arr_nama);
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
    // check_userpass();
    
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
  console.log(pajak);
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
      // console.log("ss "+val);
    array.push(val);
    total += val;
    // console.log("total "+ total);
  }
  let tarif = document.getElementsByClassName("tarif_layanan");
  let arr_harga=[];
  for(let data of tarif){
    if(data.value !=""){
      num = data.value;
      num = Math.round(num);
      arr_harga.push(num);
      console.log(num);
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
  // console.log(array);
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

function cekUsername(name){
  let username = document.getElementsByClassName('username');
  let array=[];
  for(let item of username){
    array.push(item.value);
  }
  document.getElementById("username").value=array.toString();
}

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
