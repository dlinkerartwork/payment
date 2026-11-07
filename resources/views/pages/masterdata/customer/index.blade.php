{{-- layout --}}
@extends('layouts.contentLayoutMaster')

{{-- page title --}}
@section('title','Customer')

{{-- vendor styles --}}
@section('vendor-style')
<link rel="stylesheet" type="text/css" href="{{asset('vendors/flag-icon/css/flag-icon.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/data-tables/css/jquery.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css"
href="{{asset('vendors/data-tables/extensions/Responsive/css/responsive.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/data-tables/css/select.dataTables.min.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/sweetalert/sweetalert.css')}}">
<link rel="stylesheet" type="text/css" href="{{asset('vendors/fontawesome/css/all.min.css')}}">
@endsection

{{-- page style --}}
@section('page-style')
<link rel="stylesheet" type="text/css" href="{{asset('css/pages/data-tables.css')}}">
 <style>
  
        .switch {
  position: relative;
  display: inline-block;
  width: 40px;
  max-height: 34px;
}

.switch input { 
  opacity: 0;
  width: 0;
  height: 0;  
  display:none;
}

.onoff{
  display:none;
}
.slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #e70c0c;
  -webkit-transition: .4s;
  transition: .4s;
}

.slider:before {
  position: absolute;
  content: "";
  height: 26px ;
  width: 26px;
  left: 4px;
  bottom: 4px;
  background-color: white;
  -webkit-transition: .4s;
  transition: .4s;
}

input:checked + .slider {
  background-color: #37d322;
}

input:focus + .slider {
  box-shadow: 0 0 1px #37d322;
}

input:checked + .slider:before {
  -webkit-transform: translateX(42px) !important;
  -ms-transform: translateX(42px) !important;
  transform: translateX(42px) !important;
}

/* Rounded sliders */
.slider.round {
  border-radius: 22px !important;
}

.slider.round:before {
  border-radius: 22px !important;
  opacity:1;
  border:0 !important;
  top: 3px !important;
  left: 5px !important;
  width: 22px !important;
  height: 22px !important;
}

#page-length-option{
  display:none;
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
              <h4 class="card-title">Customer</h4> 
            </div>
            <div class="col s6">
              <div class="right-align">
                @can ('Master Data Customer Create')
                  <a class="mb-6 btn waves-effect waves-light purple lightrn-1" href="{{route('customer.tambah')}}" >Tambah</a>
                @endcan
              </div>
            </div>
          </div>


          <div class="row">
            <div class="col s12">
              <table id="page-length-option" class="display table-responsive table-striped">
                <thead>
                  <tr>
                    <th>No</th>
                    <th>Customer ID</th> 
                    <th>Nama</th>
                    <th>Alias</th>
                    <th>Alamat</th>
                    <th>HP</th>
                    <th>Langganan</th>
                    
		                <th>#</th>
                  </tr>
                </thead>
                <tbody>
                
                  @php
                    $i=1;
                    $y=1;
                    $last_id='';
                  @endphp
                  @foreach ($customer as $data)
                    <tr>
                        
                        <td style="vertical-align:top;">{{$i}}</td>
                        <td style="vertical-align:top;">{{$data->cust_id}}</td> 
                        <td style="vertical-align:top;">{{$data->nama}}</td>
                        <td style="vertical-align:top;">{{$data->alias}}</td>
                        <td style="vertical-align:top;">{{$data->alamat}}</td>
                        <td style="vertical-align:top;">{{$data->hp}}</td>
                       
                        <td>
                          <table style="border:1px solid #e0e0e0;">
                          <thead>
                            <tr>
                              <th>Layanan</th>
                              <th>Harga</th> 
                              <th>Pajak</th>
                              <th>IP Address</th>
                              <th>Status</th>
                              
                            </tr>
                          </thead>
                         
                            @php 
                              
                            $tot = 0;
                            $filtered_collection = $langganan->where('cust_id','=',$data->cust_id);
                                                        @endphp
                          @foreach ($filtered_collection as $lgg)
                            
                             
                            @php
                              $tot+=$lgg->harga+$lgg->harga_pajak;
                            @endphp
                              <tr>
                                <td>
                                  {{$lgg->nama_layanan}}
                                </td>
                                <td style="width:80px">Rp. 
                                  {{number_format($lgg->harga,0,".",",")}}
                                </td>
                                <td style="width:80px">Rp. 
                                  {{number_format($lgg->harga_pajak,0,".",",")}}
                                </td>
                                <td style="width:80px">
                                    {{$lgg->ip_address}}
                                </td>
                                <td style="width:50px;">
                                  @can ('Master Data User Block')
                                    <label class="switch">
                                      <input class="onoff" style="width:40px; max-height:34px; display:none" type="checkbox" data-id="{{$lgg->langganan_id}}" data-customer_id="{{$lgg->id}}" data-cust_id="{{$lgg->cust_id}}" data-layanan_id="{{$lgg->layanan_id}}" data-nama_layanan="{{$lgg->nama_layanan}}" data-username="{{$lgg->username}}" {{$lgg->status==1?"checked":""}}>
                                      <span class="slider round" style="width:40px; max-height:34px;" ></span>
                                    </label>
                                  @endcan
                                </td>
                              </tr>
                              
                           
                          @endforeach
                          </table>
                          <table>
                          <tr>
                                <td style="text-align:right;">Total</td>
                                <td style="width:80px;"></td>
                                <td style="width:80px">Rp. {{$tot}}</td>
                                <td style="width:80px"></td>
                              </tr>
                          </table>
                        </td>
                        <td >
                          @php 
                            if($data->id!== $last_id){
                          @endphp
                          @can ('Master Data Customer Update')
                            <a class="btn round box-shadow-1 px-2 waves-effect waves-light edit cyan" aria-haspopup="true" aria-expanded="false" href="{{route('customer.edit',$data->id)}}">
                            <i class="material-icons dp48">edit</i></a> 
                          @endcan
                          
                        
                            @can ('Master Data Customer Delete')
                              <button class="btn round box-shadow-1 px-2 waves-effect waves-light red accent-2" type="button" onclick="delete_data('{{$data->id}}')" aria-haspopup="true" aria-expanded="false">
                              <i class="material-icons dp48">delete_forever</i></button>
                            @endcan
			  

                            @php 
                          }
                          @endphp
                        </td>
                    </tr>
                    @php 
                          
                     
                      $last_id = $data->id;
                      $i++;
                    @endphp
                  @endforeach

                </tbody>
                <tfoot>
                  <tr>
                    <th>No</th>
                    <th>Customer ID</th> 
                    <th>Nama</th>
                    <th>Alias</th>
                    <th>Alamat</th>
                    <th>HP</th>
                    <th>Layanan</th>
                    
                    <th>#</th>
                  </tr>
                </tfoot>
              </table>
              
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Scroll - vertical, dynamic height -->

</div>




<form id="form_delete" action="{{route('customer.delete')}}" method="post">
  @csrf
  @method('DELETE')
<input id="customer_delete_id" type="hidden" name="id" value="">
</form>

<form id="form_online" action="{{route('customer.setonline')}}" method="post">
  @csrf
	<input id="customer_online_id" type="hidden" name="id" value="">
	<input id="customer_online_customer_id" type="hidden" name="customer_id" value="">
	<input id="customer_online_cust_id" type="hidden" name="cust_id" value="">
  <input id="customer_online_layanan_id" type="hidden" name="layanan_id" value="">
	<input id="customer_online_nama_layanan" type="hidden" name="nama_layanan" value="">
  <input id="customer_online_username" type="hidden" name="username" value=""> <!-- hotspot only -->
</form>

<form id="form_offline" action="{{route('customer.setoffline')}}" method="post">
  @csrf
	<input id="customer_offline_id" type="hidden" name="id" value="">
	<input id="customer_offline_customer_id" type="hidden" name="customer_id" value="">
	<input id="customer_offline_cust_id" type="hidden" name="cust_id" value="">
  <input id="customer_offline_layanan_id" type="hidden" name="layanan_id" value="">
	<input id="customer_offline_nama_layanan" type="hidden" name="nama_layanan" value="">
  <input id="customer_offline_username" type="hidden" name="username" value=""> <!-- hotspot only -->
</form>

@endsection

{{-- vendor scripts --}}
@section('vendor-script')
<script src="{{asset('vendors/data-tables/js/jquery.dataTables.min.js')}}"></script>
<script src="{{asset('vendors/data-tables/extensions/Responsive/js/dataTables.responsive.min.js')}}"></script>
<script src="{{asset('vendors/data-tables/js/dataTables.select.min.js')}}"></script>
<script src="{{asset('vendors/jquery-validation/jquery.validate.min.js')}}"></script>
<script src="{{asset('vendors/sweetalert/sweetalert.min.js')}}"></script>
@endsection

{{-- page script --}}
@section('page-script')
<script src="{{asset('js/scripts/data-tables.js')}}"></script>
<script src="{{asset('js/scripts/advance-ui-modals.js')}}"></script>
<script>
  $( document ).ready(function() {
      
                $("#page-length-option").show(); 
      
  });
 function delete_data(id) {
   swal({
    title: "Anda yakin?",
    text: "Ingin menghapus Customer?!",
    icon: 'warning',
    dangerMode: true,
    buttons: {
      cancel: 'Tidak, Batalkan!',
      delete: 'Ya, Hapus!'
    }
  }).then(function (willDelete) {
    if (willDelete) {
      $("#customer_delete_id").val(id);
      $("#form_delete").submit();
      swal("Customer berhasil dihapus!", {
        icon: "success",
        title: 'Berhasil',
      });
    } else {
      swal("Hapus Customer dibatalkan!", {
        title: 'Dibatalkan',
        icon: "error",
      });
    }
  });
 }

$('.onoff').click(function(event){
    event.preventDefault();
    let btn = $(this);
    let parent = $(this).parent();
    let id= $(this).data("id");
    let customer_id= $(this).data("customer_id"); 
    let cust_id= $(this).data("cust_id");
    let layanan_id= $(this).data("layanan_id"); 
    let nama_layanan= $(this).data("nama_layanan"); 
    let username= $(this).data("username");  
    
    if($( this ).is( ":checked" )){
      swal({
        title: "Anda yakin?",
        text: "Ingin mengaktifkan customer?!",
        icon: 'warning',
        dangerMode: true,
        buttons: {
          cancel: 'Tidak, Batalkan!',
          delete: 'Ya, Aktifkan saja!'
        }
      }).then(function (willDelete) {
        if (willDelete) {
          let data= {
            id, 
            customer_id, 
            cust_id, 
            layanan_id, 
            nama_layanan, 
            username,
          };
          $.post("/customer/setonline", data , 
          function(result){
            if(result.result=="success"){
              swal("Customer offline!", {
                icon: "success",
                title: result.result,
              });
              btn.prop('checked', true);

            }
            else{
              swal("Customer offline!", {
                icon: "error",
                title: result.result,
              });
            }
          });

          } else {
          swal("Aktivasi customer dibatalkan!", {
            title: 'Dibatalkan',
            icon: "error",
          });
          btn.prop('checked', false);
        }
      });
    }
    else{
      swal({
        title: "Anda yakin?",
        text: "Ingin menonaktifkan customer?!",
        icon: 'warning',
        dangerMode: true,
        buttons: {
          cancel: 'Tidak, Batalkan!',
          delete: 'Ya, nonaktifkan saja!'
        }
      }).then(function (willDelete) {
        if (willDelete) {
          let data= {
            id, 
            customer_id, 
            cust_id, 
            layanan_id, 
            nama_layanan, 
            username,
          };
          $.post("/customer/setoffline", data , 
            function(result){
            if(result.result=="success"){
              swal("Customer offline!", {
                icon: "success",
                title: result.result,
              });
              btn.prop('checked', false);
              
            }
            else{
              swal("Customer offline!", {
                icon: "error",
                title: result.result,
              });
            }
          });
        
        } else {
            swal("Nonaktivasi customer dibatalkan!", {
              title: 'Dibatalkan',
              icon: "error",
            });
            btn.prop('checked', true);
        }
      });
    }
  
  
  });

function set_online(id, customer_id, cust_id, layanan_id, nama_layanan, username) {
   swal({
    title: "Anda yakin?",
    text: "Ingin mengaktifkan customer?!",
    icon: 'warning',
    dangerMode: true,
    buttons: {
      cancel: 'Tidak, Batalkan!',
      delete: 'Ya, Aktifkan saja!'
    }
  }).then(function (willDelete) {
    if (willDelete) {
      $("#customer_online_id").val(id);
      $("#customer_online_customer_id").val(customer_id);
      $("#customer_online_cust_id").val(cust_id);
      $("#customer_online_layanan_id").val(layanan_id);
      $("#customer_online_nama_layanan").val(nama_layanan);
      $("#customer_online_username").val(username); 
      $("#form_online").submit();
      swal("Customer online!", {
        icon: "success",
        title: 'Berhasil',
      });
	    } else {
      swal("Deaktivasi customer dibatalkan!", {
        title: 'Dibatalkan',
        icon: "error",
      });
    }
  });
 }

 function set_offline(id,customer_id,cust_id,layanan_id,nama_layanan,username) {
   swal({
    title: "Anda yakin?",
    text: "Ingin menonaktifkan customer?!",
    icon: 'warning',
    dangerMode: true,
    buttons: {
      cancel: 'Tidak, Batalkan!',
      delete: 'Ya, Nonaktifkan!'
    }
  }).then(function (willDelete) {
    if (willDelete) {
      $("#customer_offline_id").val(id);
      $("#customer_offline_customer_id").val(customer_id);
      $("#customer_offline_cust_id").val(cust_id);
      $("#customer_offline_layanan_id").val(layanan_id);
      $("#customer_offline_nama_layanan").val(nama_layanan);
      $("#customer_offline_username").val(username);
      $("#form_offline").submit();
      swal("Customer offline!", {
        icon: "success",
        title: 'Berhasil',
      });
    } else {
      swal("Aktivasi customer dibatalkan!", {
        title: 'Dibatalkan',
        icon: "error",
      });
    }
  });
 }

</script>
@endsection
