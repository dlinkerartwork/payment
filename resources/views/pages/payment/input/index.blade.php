{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Payment Input')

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
<!-- Latest compiled and minified CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css" integrity="sha384-HSMxcRTRxnN+Bdg0JdbxYKrThecOKuH5zCYotlSAcp1+c8xmyTe9GYg1l9a69psu" crossorigin="anonymous">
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

#prepaidDiv{
  display:none;
  position:relative;
  padding:10px; 
  border:1px solid grey;
}
.datepicker-modal{
    
    position: absolute;
    height:fit-content;
    width:fit-content;
    overflow: auto;
}
.input-group{
  display:flex;
  flex-direction: row;
  justify-content:space-between;
  gap:1rem;
}

.btn-remove-date{
  color:red;
  font-size:18px;
  padding-top:10px;
  margin-left:5px;
  cursor:pointer;

}

.infd{
  height:3rem;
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
            <div class="col s4">
              <a class="mb-6 btn waves-effect waves-light blue darken-2" href="{{route('dashboard.index')}}" >< Dashboard</a>
            </div>
          </div>
          <div class="row">
            <div class="col s12">
              <h4 class="card-title">Payment Input</h4>
            </div>

          </div>


          <div class="row">
            <div class="col s12">
                <div id="html-view-validations">
                  
                  <form class="formValidate" id="formValidate" action="{{route('payment_input.payment')}}" method="POST">
                    @csrf
                     <input type="hidden" name="submission_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    @method('POST')
                    <input type="hidden" id="customer_id" name="customer" value="" />
                    <input type="hidden" id="langganan_id" name="langganan_id" value="" />
                    <input type="hidden" id="layanan_id" name="layanan_id" value="" />
                    <input type="hidden" id="nama_layanan" name="nama_layanan" value="" />
                    <input type="hidden" id="harga" name="harga" value="" />
                    <input type="hidden" id="bayar" name="bayar" value="" />
                  </form>
                    <div class="row">
                      <div id="prepaidDiv" class="mb-5">
                        <div >
                           
                          <h4 class="modal-title">Bayar Bulan Depan</h4>
                        </div>
                        <form id="prepaidForm" action="{{route('payment_input.prepaid')}}" method="POST">
                          @csrf
                           <input type="hidden" name="submission_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                          @method('POST')
                        <div  style="padding:0 10px;height:fit-content">
                          <h6 class="col s6 m6 l6">Berapa bulan?</h6>
                          <div class="col s6 m6 l6">
                              <input type="hidden" name="customer" id="prepaidCust"/>
                              <input type="number" name="bulan" value="1" id="prepaidBln" data-lastval="1"/>
                              
                          </div>
                          <div class="alert text-center text-danger error-tanggal"></div>
                          <div  class="col s12 m12" id="tgl" style="padding: 0 5px;">
                               
                          </div> 
                          <div class="col s12 m12" style="text-align:right; font-weight:bold; margin-bottom:10px; font-size:16px" id="prepaidTotal"></div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-cancel prepaidClose mt-2" >Cancel</button>
                          <button type="button" id="prepaidPay" class="btn btn-default mt-2" data-dismiss="modal" >Bayar <i class="material-icons right">payment</i></button>
                        </div>
                        </form>
                      </div>  
                      <div class="col m12">
                        


                    


                        <label for="customer">Customer*</label>
                        <div class="input-field" style="margin-top:0px;">
                          <select class="select2 browser-default" name="customers" id="customer" placeholder="Cari customer" required>
                            <option value="">Pilih customer</option>
                          @foreach ($customer as $key)
                            <option value="{{$key->id}}">{{$key->cust_id}} - {{$key->nama}} - {{$key->alias}}</option>
                          @endforeach
                          </select>
                        </div>
                      </div>

                      <div class="input-field col l12 m12 s12" style="display:none;">
                        <label for="no_identitas">No Identitas*</label>
                        <input class="validate" required="" readonly id="no_identitas" placeholder="" name="no_identitas" type="text">
                      </div>

                      <div class="input-field col l12 m12 s12">
                        <label for="nama">Nama*</label>
                        <input class="validate"  readonly id="nama" placeholder="" name="nama" type="text">
                      </div>
                      <div class="input-field col l12 m12 s12">
                        <label for="alias">Alias*</label>
                        <input class="validate"  readonly id="alias" placeholder="" name="alias" type="text">
                      </div>

                      <div class="input-field col l12 m12 s12">
                        <label for="alamat">Alamat*</label>
                        <input class="validate"  readonly id="alamat" placeholder="" name="alamat" type="text">
                      </div>

                      <div class="input-field col l12 m12 s12" style="display:none;">
                        <label for="hp">HP*</label>
                        <input class="validate"  readonly id="hp" placeholder="" name="hp" type="text">
                      </div>

                      <div id="list_layanan" class="col s12 m12 s12 mt-2" >
                        <span id="lgn-title" style="font-weight:bold; display:none;">LANGGANAN</span>
                      
                        <ul id="dlist" class="list-group">
                        </ul>
                        <div id="bayar-semua-container" style="display:none; text-align:center; margin:20px 0;">
                          <button type="button" id="bayar-semua" class="btn waves-effect waves-light blue darken-2" disabled>
                            Bayar Semua <i class="material-icons right">payment</i>
                          </button>
                          <div id="bayar-semua-hint" class="grey-text" style="margin-top:8px; font-size:12px;">
                            Isi nominal pada setiap langganan yang belum lunas untuk membayar dalam satu invoice.
                          </div>
                        </div>
                      </div>
                      <div class="d-flex row justify-content-between gap-3 ">
                        <div id="lunas" style="display:none; background-color:green;" class="btn waves-effect waves-light lunas mt-2">
                          Lunas <i class='material-icons right'>check</i>
                        </div>
                        <div id="prepaid" style="display:none; " class="btn btn-error waves-effect waves-light prepaid mt-2">
                            Bayar bulan depan <i class="material-icons right">payment</i>    
                        </div>
                      </div>
                    </div>
                    
                </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
   
         
  </div>

  <!-- Scroll - vertical, dynamic height -->
  <!-- Modal -->
  
</div>
@if (session()->has('urls'))
    <script>
      
        window.open('{{session()->get('urls')}}', "_blank");
    </script>
@endif


@endsection

{{-- vendor scripts --}}
@section('vendor-script')
<!-- Latest compiled and minified JavaScript -->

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
  
  
  let response ="";
  $('#prepaidPay').on('click', function() {
       

      let tanggal = $(".datepicker").val();
        let valid = true;

        $(".error-tanggal").text(""); // reset error text

        // Cek tidak boleh kosong
        if (!tanggal) {
            $(".error-tanggal").text("Tanggal tidak boleh kosong.");
            valid = false;
        }

        // Cek format tanggal (yyyy-mm-dd)
        let regexTanggal = /^\d{4}-\d{2}-\d{2}$/;
        if (tanggal && !regexTanggal.test(tanggal)) {
            $(".error-tanggal").text("Format tanggal tidak valid (yyyy-mm-dd).");
            valid = false;
        }

        // Jika invalid → hentikan submit
        if (!valid) {
          console.log('not valid');
           return;
        }
      $('#prepaidPay').prop('disabled', true);
       $('#prepaidForm').submit();
      $("#tambah-button").prop('disabled', true);
      $("#tambah-button").html('Please wait...');
  });
$('#customer').on('change', function() {
  const dlist = document.getElementById('dlist');
  dlist.innerHTML="";
  $('#bayar-semua-container').hide();
  $('#bayar-semua').prop('disabled', true);
  $('#prepaidCust').val(this.value);
  $.ajax({
      type: 'GET',
      url: "{{route('payment_input.customer_details')}}",
      data: {
        id: this.value
      },
      statusCode: {

      200: function(data) {
        // console.log(data);
        if (Object.keys(data).length === 0) {
          $('#no_identitas').val("");
          $('#nama').val("");
          $('#alamat').val("");
          $('#hp').val("");
          $('#nama_layanan').val("");
          $('#harga').val("");
          $('#nominal_pajak').val("");
          $('#total_tagihan').val("");
          $('#sudah_bayar').val("");
          $('#alias').val("");
        }else {
          // console.log('error');
          // console.log(data.data);
          response = data.data
          
          $('#no_identitas').val(response.no_identitas);
          $('#nama').val(response.nama);
          $('#alias').val(response.alias);
          $('#alamat').val(response.alamat);
          $('#hp').val(response.hp);
          var x=0;
          var totalan=0;
          var sudah=0;
          response.layanan.forEach((layanan)=>{
            // $('#nama_layanan').val(response.layanan[0].nama_layanan);
            $('#nama_layanan').val(layanan.nama_layanan);
            addLayanan(layanan,x);
            // console.log(layanan.nama_layanan);
            $('#harga').val(layanan.harga);
            $('#nominal_pajak').val(layanan.nominal_pajak);
            $('#total_tagihan').val(Number(layanan.harga) + Number(layanan.nominal_pajak));
            $('#sudah_bayar').val(layanan.sudah_bayar);
            totalan += layanan.nominal_bayar;            
            sudah += layanan.sudah_bayar; 
              x+=1;
          });
          $("#lgn-title").show();
          updatePaymentButtons();  


          let container = $('#tgl');

          container.empty(); // reset input setiap berubah jumlah
           
          
           

        }
        $('#prepaidDiv').hide();
        $('#list_layanan').show();
        $('#prepaid').show();
        if (sudah < totalan){
          $('#lunas').show();
        }else{
          $('#lunas').hide();
          
        }

      },
      400: function(data) {
          var data = data;
          var message = data.responseJSON.message;
            M.toast({ html: "Error! "+data.responseJSON.message })

      },
      500: function(data) {
          M.toast({ html: "Error! Something Wrong, please contact Administrator!" })

      },
    },
  });
  
});

function addLayanan(layanan, x){
  const li=document.createElement('li');
  const div0=document.createElement('div');
  const div1=document.createElement('div');
  const div2=document.createElement('div');
  const div3=document.createElement('div');
  const div4=document.createElement('div');
  const div5=document.createElement('div');
  const div6=document.createElement('div');
  const div7=document.createElement('div');
  const div9=document.createElement('div');
  const il=document.createElement('input');
  const ih=document.createElement('input');
  const inn=document.createElement('input');
  const select_pajak=document.createElement('select');
  const label_layanan=document.createElement('label');
  const label_pajak=document.createElement('label');
  const label_harga=document.createElement('label');
  const label_nominal=document.createElement('label');
  const label_total=document.createElement('label');
  const label_sb=document.createElement('label');
  const label_b=document.createElement('label');
  const dlist = document.getElementById('dlist');
  // console.log(layanan);
  il.setAttribute("type","text");
  il.setAttribute("readonly",true);
  il.setAttribute("class","col m12 s12 list-data");
  il.setAttribute("value",layanan.nama_layanan);
  
  li.classList.add('list-group-item');
  li.classList.add('pb-6');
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
  div2.setAttribute('class','col m12 s12 list-data');
  // div2.style.textAlignLast='justify';
  ih.setAttribute("type","text");
  ih.setAttribute("readonly",true);
  ih.setAttribute("class","col m12 s12 list-data tarif_layanan");
  ih.setAttribute("value",'Rp. '+ layanan.harga);

  
  label_harga.innerHTML="Harga*";
  div2.appendChild(label_harga);
  div2.appendChild(ih);
  
  // Nominal Pajak
  // div3.classList.add("input-field");
  div3.classList.add("col");
  div3.classList.add("m12");
  div3.classList.add("s12");
  
  inn.setAttribute("type","text");
  inn.setAttribute("class","col m12 s12 nominal_pajak");
  nom = '0';
  if(layanan.nominal_pajak==null){
    nom='0';
  }else{
    nom=layanan.nominal_pajak;
  }
  inn.setAttribute("value","Rp. "+ nom);
  inn.setAttribute("readonly",true);
  inn.setAttribute("placeholder","0");
  // inn.setAttribute("onkeyup","setNominal();");
  // inn.setAttribute("onClick","this.select();");
  
  label_nominal.innerHTML="Nominal Pajak*";
  label_nominal.setAttribute("style","display:contents");
  
  let divo = document.createElement("div");
  divo.setAttribute("style", "overflow:hidden; margin-right:10px;");
  divo.appendChild(inn);
  
  div3.appendChild(label_nominal);
  div3.appendChild(divo);

  // Total Tagihan
  // div3.classList.add("input-field");
  const intt=document.createElement('input');
  div4.classList.add("col");
  div4.classList.add("m12");
  div4.classList.add("s12");
  
  intt.setAttribute("type","text");
  intt.setAttribute("class","col m12 s12 total_tagihan");
  nom = '0';
  if(layanan.nominal_bayar==null){
    nom='0';
  }else{
    nom=layanan.nominal_bayar;
  }
  intt.setAttribute("value","Rp. "+ nom);
  intt.setAttribute("readonly",true);
  intt.setAttribute("placeholder","0");
  // intt.setAttribute("onkeyup","setNominal();");
  // intt.setAttribute("onClick","this.select();");
  
  label_total.innerHTML="Total Tagihan*";
  label_total.setAttribute("style","display:contents");
  
  let divot = document.createElement("div");
  divot.setAttribute("style", "overflow:hidden; margin-right:10px;");
  divot.appendChild(intt);
  
  div4.appendChild(label_total);
  div4.appendChild(divot);

  // Sudah Bayar
  // div3.classList.add("input-field");
  const intsb=document.createElement('input');
  div5.classList.add("col");
  div5.classList.add("m12");
  div5.classList.add("s12");
  
  intsb.setAttribute("type","text");
  intsb.setAttribute("class","col m12 s12 sudah_bayar");
  // console.log('sudahbayar '+layanan.sudah_bayar);
  nom = 'Rp. 0';
  if(layanan.sudah_bayar==null){
    nom='Rp. 0';
  }else if(layanan.sudah_bayar==layanan.nominal_bayar){
    nom='Lunas';
  }else{
    nom='Rp. '+layanan.sudah_bayar;
  }
  intsb.setAttribute("value", nom);
  intsb.setAttribute("readonly",true);
  intsb.setAttribute("placeholder","0");
  // intsb.setAttribute("onkeyup","setNominal();");
  // intsb.setAttribute("onClick","this.select();");
  
  label_sb.innerHTML="Sudah Bayar*";
  label_sb.setAttribute("style","display:contents");
  
  let divos = document.createElement("div");
  divos.setAttribute("style", "overflow:hidden; margin-right:10px;");
  divos.appendChild(intsb);
  
  div5.appendChild(label_sb);
  div5.appendChild(divos);

  // Bayar
  // div3.classList.add("input-field");
  const intb=document.createElement('input');
  div6.classList.add("col");
  div6.classList.add("m12");
  div6.classList.add("s12");
  
  intb.setAttribute("type","text");
  intb.setAttribute("pattern","[0-9]+");
  intb.setAttribute("class","col m12 s12 bayar");
  intb.setAttribute("data-num",x);
  
  intb.setAttribute("placeholder","Rp. 0");
  // intb.setAttribute("onkeyup","setNominal();");
  // intb.setAttribute("onClick","this.select();");
  intb.setAttribute("oninput","this.value = this.value.replace(/[^0-9]/g, ''); updatePaymentButtons();");
  intb.setAttribute("onkeyup","cekinput("+x+")");
  
  label_b.innerHTML="Bayar*";
  label_b.setAttribute("style","display:contents");
  
  let divob = document.createElement("div");
  divob.setAttribute("style", "overflow:hidden; margin-right:10px;");
  divob.appendChild(intb);
  
  div6.appendChild(label_b);
  div6.appendChild(divob);

  //Tombol Bayar
  // const div6=document.createElement('div>');
  div7.setAttribute('class','btn waves-effect waves-light right tambah');
  
  div7.setAttribute("data-url",document.getElementById("formValidate").getAttribute("action"));
  div7.setAttribute("data-langganan_id",layanan.lgn_id);
  div7.setAttribute("data-layanan_id",layanan.layanan_id);
  div7.setAttribute("data-nama_layanan",layanan.nama_layanan);
  div7.setAttribute("data-harga",layanan.nominal_bayar);
  div7.setAttribute("data-sudah-bayar", layanan.sudah_bayar || 0);
  div7.setAttribute("data-num",x);
  div7.setAttribute("disabled",true);
  
  // div7.setAttribute("data-nominal_pajak",layanan.nominal_pajak);
  if(layanan.sudah_bayar>=layanan.nominal_bayar){
    intb.setAttribute('readonly',true);
  }else{
    div7.setAttribute("onclick","pay(this)");
    div7.style.cursor='pointer'; 
  }
  div7.innerHTML="Bayar <i class='material-icons right'>send</i>";

  div0.appendChild(div1);
  div0.appendChild(div2);
  div0.appendChild(div3);
  div0.appendChild(div4);
  div0.appendChild(div5);
  div0.appendChild(div6);
  li.appendChild(div0);
  li.appendChild(div7);
  dlist.appendChild(li);
}

// Update every payment action from the actual values in the service rows.
// A full payment row remains locked; valid partial payments are still allowed.
function updatePaymentButtons() {
  var rows = $('#dlist > li');
  var payable = 0;
  var entered = 0;
  var allValid = true;

  rows.each(function() {
    var input = $(this).find('.bayar');
    var button = $(this).find('.tambah');
    if (!input.length || !button.length) return;

    var isPayable = !input.prop('readonly');
    var amount = Number(input.val());
    var remaining = Number(button.attr('data-harga')) -
                    Number(button.attr('data-sudah-bayar'));

    if (!isPayable || remaining <= 0) {
      button.attr('disabled', true);
      return;
    }

    payable++;
    if (input.val() !== '' && Number.isSafeInteger(amount) && amount > 0 && amount <= remaining) {
      entered++;
    } else if (input.val() !== '') {
      allValid = false;
    }
  });

  // A combined submission is only offered for two or more unpaid services.
  var allFilled = payable >= 2 && entered === payable && allValid;
  $('#bayar-semua-container').toggle(payable >= 2);
  $('#bayar-semua').prop('disabled', !allFilled || !!$('#formValidate').data('submitting'));

  rows.each(function() {
    var input = $(this).find('.bayar');
    var button = $(this).find('.tambah');
    if (!input.length || !button.length) return;
    var amount = Number(input.val());
    var remaining = Number(button.attr('data-harga')) -
                    Number(button.attr('data-sudah-bayar'));
    var allowed = !allFilled && !input.prop('readonly') &&
                  input.val() !== '' && Number.isSafeInteger(amount) &&
                  amount > 0 && amount <= remaining &&
                  !$('#formValidate').data('submitting');
    if (allowed) {
      button.removeAttr('disabled');
    } else {
      button.attr('disabled', true);
    }
  });
}

function cekinput(x) {
  updatePaymentButtons();
}

// Collect one line for every unpaid service, then POST them as a single invoice.
// The controller issues one invoice number for the entire form submission.
$('#bayar-semua').on('click', function() {
  updatePaymentButtons();
  if ($(this).prop('disabled') || $('#formValidate').data('submitting')) return;

  var ids = [], services = [], names = [], prices = [], amounts = [];
  $('#dlist > li').each(function() {
    var input = $(this).find('.bayar');
    var button = $(this).find('.tambah');
    if (!input.length || input.prop('readonly')) return;

    var amount = Number(input.val());
    var remaining = Number(button.attr('data-harga')) -
                    Number(button.attr('data-sudah-bayar'));
    if (!Number.isSafeInteger(amount) || amount <= 0 || amount > remaining) return;

    ids.push(button.attr('data-langganan_id'));
    services.push(button.attr('data-layanan_id'));
    names.push(button.attr('data-nama_layanan'));
    prices.push(button.attr('data-harga'));
    amounts.push(amount);
  });

  if (ids.length < 2 || ids.length !== $('#dlist .bayar:not([readonly])').length) {
    alert('Isi nominal valid pada semua layanan yang belum lunas.');
    return;
  }

  $('#customer_id').val($('#customer').val());
  $('#langganan_id').val(ids.join(','));
  $('#layanan_id').val(services.join(','));
  $('#nama_layanan').val(names.join(','));
  $('#harga').val(prices.join(','));
  $('#bayar').val(amounts.join(','));
  $('#formValidate').submit();
});

// Prevent accidental double-click submissions on both payment forms.
$('#formValidate, #prepaidForm').on('submit', function (event) {
  if ($(this).data('submitting')) {
    event.preventDefault();
    return false;
  }
  $(this).data('submitting', true);
  $(this).find('button[type="submit"]').prop('disabled', true);
});

$('#lunas').on('click', function() {

  var btn_pay= document.getElementsByClassName('tambah');
  var sudah_bayar= document.getElementsByClassName('sudah_bayar');
  var id_lgn=[];
  var id_lyn=[];
  var nama_lyn=[];
  var harga_lgn=[];
  var bayar_lgn=[];
  for(var x=0; x<btn_pay.length;x++){
    // console.log(sudah_bayar[x].value);
    var sb=sudah_bayar[x].value.split(' ');
    if(sb.length>1){
      var lgn_id=parseInt(btn_pay[x].getAttribute('data-langganan_id'));
      var lyn_id=parseInt(btn_pay[x].getAttribute('data-layanan_id'));
      var lyn_nama=btn_pay[x].getAttribute('data-nama_layanan');
      var lgn_harga=parseInt(btn_pay[x].getAttribute('data-harga'));
      var lgn_bayar=lgn_harga-sb[1];
      id_lgn.push(lgn_id);
      id_lyn.push(lyn_id);
      nama_lyn.push(lyn_nama);
      harga_lgn.push(lgn_harga);
      bayar_lgn.push(lgn_bayar);
    }
    $('#customer_id').val( $('#customer :selected').val());
    $('#langganan_id').val(id_lgn);
    $('#layanan_id').val(id_lyn);
    $('#nama_layanan').val(nama_lyn);
    $('#harga').val(harga_lgn);
    $('#bayar').val(bayar_lgn);
  }
  
  $('#formValidate').submit();
      $("#tambah-button").prop('disabled', true);
      $("#tambah-button").html('Please wait...');
  
});

function pay(e){
  if (e.hasAttribute('disabled') || $('#formValidate').data('submitting')) return;
  $('#customer_id').val( $('#customer :selected').val());
  $('#langganan_id').val(e.getAttribute('data-langganan_id'));
  $('#layanan_id').val(e.getAttribute('data-layanan_id'));
  $('#nama_layanan').val(e.getAttribute('data-nama_layanan'));
  $('#harga').val(e.getAttribute('data-harga'));
  var x = e.getAttribute("data-num");
  var bayarEl = document.getElementsByClassName('bayar');
  if(bayarEl[x].value<=0 || bayarEl[x].value== ""){
    alert('Nominal pembayaran harus diisi');
    return;
  }
  $('#bayar').val(bayarEl[x].value);
  // $('#formValidate').submit();

  var elemTagihan = document.getElementsByClassName('total_tagihan');
  var tagihan = parseInt(elemTagihan[x].value.split(' ')[1]);
  var elemSudahBayar = document.getElementsByClassName('sudah_bayar');
  var sudah_bayar = parseInt(elemSudahBayar[x].value.split(' ')[1]);
  var elemBayar = document.getElementsByClassName('bayar');
  var bayar = parseInt(elemBayar[x].value);

 
    if (sudah_bayar+bayar>tagihan) {
      swal({
         title: "Jumlah pembayaran layanan "+$('#nama_layanan').val()+" melebihi tagihan",
          //text: "Apakah anda ingin melanjutkan pembayaran? jika anda melanjutkan pembayaran maka pembayaran yang Anda input akan masuk ke tagihan bulan berikutnya!",
         icon: 'warning',
         dangerMode: true,
         buttons: {
           cancel: 'Batalkan!',
           //delete: 'Ya, Bayar Saja!'
         }}).then(function (aksi) {
         if (aksi) {
          // console.log('aksi');
          $('#fxormValidate').submit();
           $("#tambah-button").prop('disabled', true);
           $("#tambah-button").html('Please wait...');

           swal("Pembayaran berhasil!", {
             icon: "success",
             title: 'Berhasil',
           });
         } else {
           swal("Pembayaran dibatalkan!", {
             title: 'Dibatalkan',
             icon: "error",
           });
         }
       });
    }else if (sudah_bayar>=tagihan) {
      @if (\App\Models\Setting::where('key', 'lock_input')->first()->value==1)
        swal({
         title: "Pelanggan sudah membayar lunas tagihan layanan "+$('#nama_layanan').val()+" untuk bulan ini!",
         text: "Apakah anda ingin melanjutkan pembayaran? jika anda melanjutkan pembayaran maka pembayaran yang Anda input akan masuk ke tagihan bulan berikutnya!",
         icon: 'warning',
         dangerMode: true,
         buttons: {
           cancel: 'Tidak, Batalkan!',
           delete: 'Ya, Bayar Saja!'
         }
       }).then(function (aksi) {
         if (aksi) {
          // console.log('aksi');
          $('#formValidate').submit();
           $("#tambah-button").prop('disabled', true);
           $("#tambah-button").html('Please wait...');

           swal("Pembayaran berhasil!", {
             icon: "success",
             title: 'Berhasil',
           });
         } else {
           swal("Pembayaran dibatalkan!", {
             title: 'Dibatalkan',
             icon: "error",
           });
         }
       });
      @else
          swal({
           title: "Pelanggan sudah membayar lunas tagihan untuk layanan "+$('#nama_layanan').val()+" untuk bulan ini!",
           text: "Anda tidak bisa melakukan pembayaran untuk tagihan ini!",
           icon: 'warning',
           dangerMode: true,
           buttons: {
             cancel: 'Mengerti!'
           }
         });
      @endif
    }else {
      $('#formValidate').submit();
      $("#tambah-button").prop('disabled', true);
      $("#tambah-button").html('Please wait...');
    }
}

 $('#prepaid').on('click', function(){
    $('#prepaidBln').val(1);
    let container = $('#tgl');
    container.empty();
    $('#prepaidDiv').show();
    $('#list_layanan').hide();
    $('#lunas').hide();
    $('#prepaid').hide();
    response.layanan.forEach((layanan)=>{
              container.append(`
                  <div class="toremove justify-content-start" style="display: flex; border: 1px solid grey; padding: 10px;">
                      <div class="col l12 m12 s12" style="border-right: 1px solid lightgray;">
                        <label class="col l6 m6 s12">`+ layanan.nama_layanan +`</label>
                        <input type="hidden" name="lgn_id[]" value="`+ (parseInt(layanan.lgn_id)) +`">
                        <input type="hidden" name="layanan_id[]" value="`+ (parseInt(layanan.layanan_id)) +`">
                        <input type="hidden" name="nama_layanan[]" value="`+ layanan.nama_layanan +`">
                        <input type="hidden" name="harga[]" value="`+ (parseFloat(layanan.harga) + parseFloat(layanan.nominal_pajak)) +`" required>
                        <div class="infd col l3 m3 s12">
                          <input type="number" name="nominal[]" class="form-control" placeholder="Nominal" value="" required>
                        </div>
                        <div class="infd col l3 m3 s12"> <input placeholder="Tanggal Bayar" type="text" name="tanggal[]" class="datepicker" required></div>
                      </div>
                      <span class="d-flex btn-remove-date align-items-center" style="display:flex;padding: 0 10px;flex: 1;justify-content: space-around;"><i class="fa fa-trash"></i></span>
                  </div>
                  
              `);
            });

       
            $('.datepicker').datepicker({
              format : 'yyyy-mm-dd',
            });
           
    hitungTotal();
    const targetElement = document.getElementById('main');
    targetElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  $('.prepaidClose').on('click', function(){
    $('#prepaidDiv').hide();
    $('#list_layanan').show();
    $('#lunas').show();
    $('#prepaid').show();
 });
 $('#prepaidBln').on('keyup', function(){
    hitungTotal();
 });
 $('#prepaidBln').on('change', function(){
    hitungTotal();
 });
 
 function hitungTotal(){
    let total = 0;
    response.layanan.forEach((layanan)=>{ 
      total += (parseFloat(layanan.harga) + parseFloat(layanan.nominal_pajak));
    });
    
    $('#prepaidTotal').html('Total: Rp. '+(total * parseFloat($('#prepaidBln').val())).toLocaleString("id-ID"));
 }

 $('#prepaidBln').on('input', function () {
    let jumlah = parseInt($(this).val()) || 0;
    let container = $('#tgl');
    let curval = $(this).val();
    var lastval = $('#prepaidBln').attr('data-lastval');
    container.empty(); // reset input setiap berubah jumlah
    $('#prepaidDiv').height('fit-content');
    $('.modal').css('max-height', 'fit-content');
    for (let i = 1; i <= jumlah; i++) {
      response.layanan.forEach((layanan)=>{
        container.append(`
            <div class="toremove justify-content-start" style="display: flex; border: 1px solid grey; padding: 10px;">
                      <div class="col l12 m12 s12" style="border-right: 1px solid lightgray;">
                        <label class="col l6 m6 s12">`+ layanan.nama_layanan +`</label>
                        <input type="hidden" name="lgn_id[]" value="`+ (parseInt(layanan.lgn_id)) +`">
                        <input type="hidden" name="layanan_id[]" value="`+ (parseInt(layanan.layanan_id)) +`">
                        <input type="hidden" name="nama_layanan[]" value="`+ layanan.nama_layanan +`">
                        <input type="hidden" name="harga[]" value="`+ (parseFloat(layanan.harga) + parseFloat(layanan.nominal_pajak)) +`" required>
                        <div class="infd col l3 m3 s12">
                          <input type="number" name="nominal[]" class="form-control" placeholder="Nominal" value="" required>
                        </div>
                        <div class="infd col l3 m3 s12"> <input placeholder="Tanggal Bayar" type="text" name="tanggal[]" class="datepicker" required></div>
                      </div>
                      <span class="d-flex btn-remove-date align-items-center" style="display:flex;padding: 0 10px;flex: 1;justify-content: space-around;"><i class="fa fa-trash"></i></span>
                  </div>
        `);
        
        let trmvH=document.getElementsByClassName('toremove')[0].offsetHeight;
        let curH = document.getElementById('prepaidDiv').offsetHeight;
        if(curval>lastval && curH>560){
          // $('#prepaidDiv').height(curH+trmvH);
        } 
      });
    }
    $('.datepicker').datepicker({
      format : 'yyyy-mm-dd',
    });
    $(this).attr("data-lastval", curval);
});

 $("#tgl").on('click', '.btn-remove-date', function () {
        $(this).closest('.toremove').remove();
        updateJumlah();
        hitungTotal();
    });

    // Update input jumlah setelah hapus manual
    function updateJumlah() {
        let count = $("#tgl .input-group").length;
        $("#prepaidBln").val(count);
    }

    $(document).ready(function(){
      $('.datepicker').datepicker({
        format : 'yyyy-mm-dd',
      });
    
    @if (session('msg'))
      swal({
           title: "{{session('msg')}}",
           text: "Anda tidak bisa melakukan pembayaran untuk tagihan ini!",
           icon: 'error',
           dangerMode: true,
           buttons: {
             cancel: 'OK'
           }
         });
    @endif
  });
</script>
@endsection
