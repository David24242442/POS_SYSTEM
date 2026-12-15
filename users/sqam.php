<?php
session_start();
if(!isset($_SESSION['ID'])){
	header('location:../index.php');
	exit;
}
	
include('../postfolder/connexion.php');

logActivity($bdd,$_SESSION['ID'], 'Open manual stock addition', 'User', 'Stock');
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title></title>
<style>
    
    #productListing > div{
        cursor: pointer;
        padding:5px 10px;
        transition: .3s;
    }
    #productListing > div:hover{
        background-color: #f1f1f1a1;
    }
    #productListing > div:active{
        transform: scale(.95);
    }
    #productListing > div.activeproduct{
        background-color: #f1f1f1;
    }
    td, th{
        border:0;
    }
    tr{
        border-bottom: 1px solid #f1f1f1;
    }
    #chooseCustomerModal .modal-content{
        max-height: 80%;
        overflow-y: auto;
    }
    .customerselect{
        cursor: pointer;
        transition: .3s;
        border-bottom: 1px solid #eee;
    }
    .customerselect:hover, .selecteddcustomer{
        background-color: #e5e5e5;
    }
    .customerselect:active{
        transform: scale(1.05);
    }
</style>

</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>


    <div id='app'>

        <div>
            <div class="bg-white p-3">
            
                <div class="">
                    <div class="rounded-lg row pb-3" >

                        <div class="col-5">
                            <input
                                type="search"
                                v-model="productsearch"
                                placeholder="Search for product"
                                class="w-100 mb-3 rounded-lg form-control"
                            />

                            <div class="overflow-y-auto border rounded-lg" id="productListing" style="max-height: 180px;">
                                <div
                                    v-for="p in productslist"
                                    :key="p.item_id"
                                    :class="[p.item_id === activeproduct?.item_id ? 'activeproduct' :'', p.item_quantity == 0 ? 'text-danger opacity-50' : '']"
                                    @click="handleactiveproduct(p)"
                                    >
                                    <b>{{ p.item_name }}</b>
                                </div>
                            </div>
                        </div>

                        <div class="col-7 d-flex flex-column justify-content-between">

                            
                            <div class="bg-light mb-2 p-2">
                                <div class="row">
                                   

                                    <div class="col">
                                        <b>Current Stock:</b>
                                        {{ activeproduct?.item_quantity }}
                                    </div>
                                </div>

                                <div class="gap-3 d-flex mt-4">
                                    <input
                                        v-model="qty"
                                        :min="0"
                                        :step="0.1"
                                        type="number"
                                        placeholder="Quantity received"
                                        class=" form-control w-auto"
                                        id="qty"
                                        @keyup.enter="addproduct"

                                    />
                                    <button
                                        class="btn btn-success w-auto"
                                        @click="addproduct"
                                    > Add stock</button>
                                </div>

                            </div>
                            
                        </div>

                    </div>
                </div>

                <table class="w-100">
                    <thead class="border" >
                        <tr>
                            <th class="px-4 py-2 text-left text-sm">Item ID</th>
                            <th class="px-4 py-2 text-left text-sm">Item Name</th>
                            <th class="px-4 py-2 text-center text-sm">Quantity</th>
                            
                            <th class="px-4 py-2 text-right text-sm">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                        v-for="(item, index) in cart"
                        :key="item.product.item_id"
                        class="border-b"
                        :class="[cartproductselected === index ? 'bg-secondary-subtle ' : '']"
                        @click="cartproductselect(index)"
                        >
                            <td class="px-4  py-2">{{ item.product.item_id }}</td>
                            <td class="px-4  py-2">{{ item.product.item_name }}</td>
                            <td class="px-4  py-2">
                                <div class="d-flex justify-content-center align-items-center gap-2">
                                    <button
                                        class="btn btn-secondary btn-sm"
                                        @click.stop="decrementproduct(index)"
                                        >
                                        <i class="bi bi-dash" ></i>
                                    </button>

                                    <span class="text-center w-20">{{ item.qty }}</span>
                                    <button
                                        icon="pi pi-plus"
                                        class="btn btn-secondary btn-sm"
                                        @click.stop="incrementproduct(index)"
                                    >
                                        <i class="bi bi-plus" ></i>
                                    </button>
                                </div>
                            </td>
                            
                            <td class="px-4 py-2 text-center">
                                <button
                                    class="btn btn-danger btn-sm"
                                    @click.stop="cartproductremove(index)"
                                >
                                    <i class="bi bi-trash " ></i>
                                </button>
                            </td>
                        </tr>
                        <tr v-if="cart.length === 0">
                        <td colspan="6" class="px-4 py-2 text-center" >Stock list is empty</td>
                        </tr>
                    </tbody>
                </table>

                <div v-if="cart.length > 0" class="d-flex justify-content-end mt-5">
                    <button
                        class="btn btn-danger  px-4"
                        @click="clearlist">
                        <i class="bi bi-trash" ></i>
                        Clear list
                    </button>
                </div>

                <div class="p-4 rounded-lg mt-4" >
                    

                    <button
                        icon="pi pi-save"
                        class="btn btn-primary text-white px-3"
                        :disabled="placingorder"
                        @click.stop="placeOrder(index)"
                    >
                        Save
                    </button>

                </div>
            </div>
        </div>

        
    </div>


</section>	
<?php include('../admin/footer.php');?>
<script src="../js/vue.global.js"> </script> 
<script type="text/javascript">

    const { createApp, ref, computed, reactive, onMounted, watch } = Vue;

    // Variable declarations Start
        const placingorder = ref(false);
        const qty = ref(null);
        const cart = ref([]);
        

        const productsearch = ref('');
        const customersearch = ref('');
        const products = ref([]);
        const productslist = ref([]);
        
        
        const activeproduct = ref(null);
        const cartproductselected = ref(null);
        const selectedcustomer = ref(null);
    // Variable declarations End

    

        watch(productsearch, (newv) => {
            productslist.value = newv ? products.value.filter(product => product.item_name.toLowerCase().includes(newv.toLowerCase()) || product.item_barcode.toLowerCase().includes(newv.toLowerCase())): products.value;
        });

        

    
    // Functions Start
        

        const handleactiveproduct = (p) => {
            
            activeproduct.value = activeproduct.value?.item_id === p.item_id ? null : p;
            qty.value = 0;
            $('#qty').focus();
        };

        const addproduct = () => {
            if (!qty.value) {
                notify('error', 'Please enter quantity')
                return;
            }

            
            const citem = cart.value.find(item => item.product.item_id === activeproduct.value.item_id);

            if (citem) {

                const finalqty = parseFloat(citem.qty) + parseFloat(qty.value);
                
                citem.qty = finalqty;

            } else {
                const obj = {
                    product: activeproduct.value,
                    qty: qty.value,
                    
                };
                cart.value.push(obj);
            }

            qty.value = null;
            activeproduct.value = null;
        };

        const cartproductselect = (index) => {
            cartproductselected.value = cartproductselected.value === index ? null : index;
        };

        const clearlist = () => {
            cart.value = [];
            cartproductselected.value = null;
        };

        const cartproductremove = (index) => {
            cart.value.splice(index, 1);
            cartproductselected.value = null;
        };

        const decrementproduct = (index) => {
            const citem = cart.value[index];
            if (citem.qty > 1) {
                citem.qty = parseFloat(citem.qty) - 1;
                
            } else {
                toast.add({ severity: 'error', summary: 'Error', detail: "You can't reduce any further", life: 3000 });
        }
        };

        const incrementproduct = (index) => {
            const citem = cart.value[index];
            citem.qty = parseFloat(citem.qty) + 1;
            

        };

        const placeOrder = () => {

            if (cart.value.length === 0) {
                notify('error', 'Please add a product')
                return;
            }
           
            const data = {
                stockaddition: true,
                cart: cart.value,
            };

            placingorder.value = true;


            $.ajax({
                url:'postfolder/itemOperations.php',
                type: 'POST',
                data: data,
                dataType:'text',
                success: function(donnee,statut){

                    ss(donnee)

                    if(donnee.trim() == 'ok'){
                        // location.href = 'receipt.php?sa_id='+donnee.salesId
                        notify('success', 'Stock added successfully', function(){
                            location.reload()
                        })
                    }else{
                        placingorder.value = false
                        ss(donnee)
                        notify('error', 'Something went wrong')
                    }
                },
                error:function(donnee){
                    placingorder.value = false
                    ss(donnee)
                }
            })
        };

        const cancelorder = () => {
            cart.value = [];
            cartproductselected.value = null;
           
        }
    // Functions End

    
    fetch("postfolder/itemOperations.php?sqainit=1")
        .then(response => response.json())
        .then(data => {
            products.value = productslist.value = data. products
            
        });
    
    createApp({
        setup() {
            return {
                cart, products, productslist,  productsearch,  qty, activeproduct, cartproductselected, placingorder, 

                addproduct, decrementproduct, incrementproduct, cartproductselect, cartproductremove, clearlist, handleactiveproduct, placeOrder, cancelorder
            }
        }
    }).mount('#app')



</script>
<style>
    .cmodal{
        display: block;
    }
</style>
</body>
</html>