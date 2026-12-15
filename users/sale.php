<?php
session_start();
if(!isset($_SESSION['ID'])){
	header('location:../index.php');
	exit;
}
	
include('../postfolder/connexion.php');

    logActivity($bdd, $_SESSION['ID'], 'Open order creation screen', 'User', 'Order');

?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title></title>
<style>
    #productListing::-webkit-scrollbar {
        width: 5px;
    }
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
                                {{ p.item_name }} <b>@{{ p.item_price }}</b>
                                </div>
                            </div>
                        </div>

                        <div class="col-7 d-flex flex-column justify-content-between">

                            <div class="d-flex justify-content-between p-1 border rounded">
                                <div>
                                    <h6>Customer</h6>
                                    <span class="fw-bold">{{ selectedcustomer ? selectedcustomer.co_name : 'No customer selected' }}</span>
                                </div>
                                <button
                                    class="btn btn-secondary btn-sm w-auto align-self-center"
                                    @click="choosingcustomer = true"
                                >
                                    {{ selectedcustomer ? 'Change' : 'Select'  }}
                                </button>
                            </div>
                            <div class="bg-light mb-2 p-2">
                                <div class="row">
                                    <div class="col">
                                        <b>Total Price:</b>
                                        {{ itemtotal }}
                                    </div>

                                    <div class="col">
                                        <b>available Quantity:</b>
                                        {{ activeproduct?.item_quantity }}
                                    </div>
                                </div>

                                <div class="gap-3 d-flex mt-4">
                                    <input
                                        v-model="qty"
                                        :min="0"
                                        :step="0.1"
                                        type="number"
                                        placeholder="Quantity"
                                        class=" form-control w-auto"
                                        id="qty"
                                        @keyup.enter="addproduct"

                                    />
                                    <button
                                        class="btn btn-success w-auto"
                                        @click="addproduct"
                                    > Add Item</button>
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
                            <th class="px-4 py-2 text-left text-sm">Unit Price</th>
                            <th class="px-4 py-2 text-left text-sm">Total</th>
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
                            <td class="px-4 py-2">{{ item.itemprice }}</td>
                            <td class="px-4 py-2">{{ item.total.toFixed(2) }}</td>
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
                        <td colspan="6" class="px-4 py-2 text-center" >Cart is empty</td>
                        </tr>
                    </tbody>
                </table>

                <div v-if="cart.length > 0" class="d-flex justify-content-end mt-5">
                    <button
                        class="btn btn-danger  px-4"
                        @click="clearlist">
                        <i class="bi bi-trash" ></i>
                        Clear Cart
                    </button>
                </div>

                <!-- Order Summary -->
                <div class="p-4 rounded-lg " >
                    <h3 class="text-base sm:text-lg font-semibold mb-3 " >Order Summary</h3>

                    <div class="row justify-content-between">
                        <div class="my-3 col-4 ">

                            <label class="form-label">Order channel *</label>
                            <select class="form-select form-select-sm mb-2" v-model="selectedchannel">
                                <option v-for="c in channels" :key="c" :value="c.id">{{ c.name }} </option>
                            </select>

                            <div class="d-flex align-items-center gap-3 mb-2" v-if="options.store_is_disc_active == 1">
                                <input
                                    v-model="discountvalue"
                                    type="number"
                                    placeholder="Discount"
                                    step="0.1"
                                    class="w-80 rounded-lg form-control form-control-sm"
                                />
                                <div class="form-check">
                                    <input
                                        class='form-check-input
                                        check-custom-width'
                                        type="checkbox"
                                        id="discountpercentcheck"
                                        v-model="discountpercentcheck"
                                        style="width: 19px; height: 19px;"
                                    >
                                    <label style='display: inline-block;' for='discountpercentcheck' class='form-check-label'>%</label>
                                </div>
                            </div>

                            <input
                                v-model="deliveryfee"
                                type="number"
                                placeholder="Delivery Fee"
                                step="0.1"
                                class="w-100 rounded-lg form-control form-control-sm mb-2"
                            />

                            <textarea
                                v-model="note"
                                rows="1"
                                placeholder="Add Note"
                                class="w-100 rounded-lg form-control form-control-sm"
                                
                            ></textarea>
                        </div>

                        <div class="p-2 col border rounded">
                            <div class="text-center d-flex flex-wrap gap-1">
                                <button
                                    v-for="payment in paymentsmethodsleft"
                                    :key='payment'
                                    class="btn btn-info btn-sm me-2"
                                    @click="addpaymenttoorder(payment)"
                                >
                                    <i class="bi bi-plus" ></i>
                                    {{ payment.name }}
                                </button>
                            </div>

                            <div v-for="(payment, index) in addedpayments" :key="payment.id" class=" d-flex flex-column">
                    
                                <span style='display: inline-block; min-width: 150px; font-weight: 600'>{{ payment.pay.name }}</span>
                                <div class="row p-3 gap-2">
                                    <input
                                        class="form-control col"
                                        type='number'
                                        v-model='payment.amount'
                                        step="0.1"
                                    >

                                    <input
                                        v-if="payment.pay.name !== 'Cash'"
                                        class="form-control  col"
                                        placeholder="Transaction id"
                                        type='text'
                                        v-model='payment.reference'
                                    >

                                    <button class="ms-auto border-0 bg-transparent col-1" @click="removepayment(index)">
                                        <i class="bi bi-x-lg text-danger" ></i>
                                    </button>
                                </div>
                                <!-- <button style="margin-left:10px;padding:7px" @click="removepayment(index)">X</button> -->
                                
                            </div>
                        </div>
                        
                        <div class="col-4 d-flex flex-column gap-1">
                            <div class="d-flex justify-content-between">
                                <span class="font-medium">Gross Amount:</span>
                                <span>{{ total.toFixed(2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="font-medium">Discount:</span>
                                <span>{{ discounttotal }}</span>
                            </div>
                            <div v-if="deliveryfee" class="d-flex justify-content-between">
                                <span class="font-medium">Delivery:</span>
                                <span>{{ deliveryfee }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="font-medium">Net Amount:</span>
                                <span>{{ netAmount }}</span>
                            </div>
                            <div
                                v-if="total"
                                class="mt-2 d-flex justify-content-between"
                                :class="[computedAmount > 0 ? 'text-danger' : 'text-success']"
                            >
                                <span class="font-medium">To Complete:</span>
                                <span>{{ computedAmount }}</span>
                            </div>
                            <div class="d-flex  justify-content-end gap-3 mt-4">

                                <button
                                    class="btn btn-danger text-white px-4"
                                    @click="cancelorder"
                                >
                                    Cancel
                                </button>

                                <button
                                    :disabled="!total || placingorder || addedpayments.length === 0"
                                    class="btn btn-primary text-white px-4"
                                    @click="placeOrder"
                                >
                                    <span class="spinner-border spinner-border-sm " v-if="placingorder"  aria-hidden="true"></span>
                                    Place Order
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <div id="chooseCustomerModal" class="cmodal" v-if='choosingcustomer'>
            <div class="cmodal-content cmodal-lg" style="height: 86%;">
                <span class="cclose" @click="choosingcustomer = false">&times;</span>

                <div class="cmodal-header">
                    <h3>Customers</h3>
                </div>

                <div style="height: calc( 100% - 101px); ">
                    <input
                        v-model="customersearch"
                        type="text"
                        class="form-control"
                        placeholder="Search"
                    />

                    <div class="cmodal-body p-2 bg-light my-2 rounded" style="height: calc( 100% - 101px); height: calc(100% - 50px);overflow-y: auto;">
                        <div
                            v-for="customer in customerslist"
                            :key="customer.co_id"
                            class="p-2 customerselect"
                            :class="selectedcustomer?.co_id === customer.co_id ? 'selecteddcustomer' : ''"
                            @click="handlecustomerselect(customer)"
                        >
                            <div class="row justify-content-between">
                                <div class="col">
                                    <span >{{
                                        customer.co_name
                                    }}</span>
                                </div>
                                <div class="col">
                                    <span >{{
                                        customer.co_contact
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                </div>
                <div class="cmodal-footer mt-0">
					<button 
						class="btn btn-secondary  cmodal-cancel px-3"
                        @click="choosingcustomer = false" >
							Close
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
        const choosingcustomer = ref(false);
        const placingorder = ref(false);
        const qty = ref(null);
        const cart = ref([]);
        const discountpercentcheck = ref(false);
        const discountvalue = ref(null);
        const deliveryfee = ref(null);
        const note = ref('');

        const productsearch = ref('');
        const customersearch = ref('');
        const products = ref([]);
        const productslist = ref([]);
        const customers = ref([]);
        const customerslist = ref([]);
        const payment_methods = ref([]);
        const options = ref()
        const channels = ref([])
        const selectedchannel = ref(1)

        let addedpayments = ref([]);
        let paymentsmethodsleft = ref([])
        let paymentsadded = ref()
        

        const activeproduct = ref(null);
        const cartproductselected = ref(null);
        const selectedcustomer = ref(null);

    // Variable declarations End

    // Computed Properties Start
        const total = computed(() => cart.value.reduce((a, b) => a + b.total, 0));
        const payAmount = computed(() => addedpayments.value.reduce((a, b) => a + b.amount, 0));

        const discounttotal = computed(() => discountvalue.value ? (discountpercentcheck.value ? ((discountvalue.value * total.value) / 100).toFixed(2) : discountvalue.value) : 0);

        const finaldelivery = computed(() => deliveryfee.value ? deliveryfee.value : 0);

        const netAmount = computed(() => (parseFloat(total.value - discounttotal.value) + parseFloat(finaldelivery.value)).toFixed(2));

        const computedAmount = computed(() => total.value ? (netAmount.value - payAmount.value).toFixed(2) : payAmount.value);
        

        paymentsmethodsleft = computed(() => payment_methods.value.filter((payment) => !addedpayments.value.map((pay) => pay.pay.id).includes(payment.id)))
            
        paymentsadded = computed(() => addedpayments.value.map((i) => i.pay).flat())
        
        let totalamount = computed(() => addedpayments.value.reduce((a, b) => a + (parseFloat(b.amount) || 0), 0))

        const itemprice = computed(() => 
        activeproduct.value ? 
            parseFloat(activeproduct.value.item_price).toFixed(2) :
            0
        );

        const itemtotal = computed(() => activeproduct.value ? parseFloat((itemprice.value * qty.value).toFixed(2)) : 0);


    // Computed Properties End

        watch(productsearch, (newv) => {
            productslist.value = newv ? products.value.filter(product => product.item_name.toLowerCase().includes(newv.toLowerCase()) || product.item_barcode.toLowerCase().includes(newv.toLowerCase())): products.value;
        });

        watch(customersearch, (newv) => {
            customerslist.value = customers.value.filter(customer => customer.co_name.toLowerCase().includes(newv.toLowerCase()) || customer.co_contact.includes(newv));
        });

    
    // Functions Start
        selectcustomertray = () => {
            $('#chooseCustomerModal').slideDown(100)
        }

        const handlecustomerselect = (c) => {
            selectedcustomer.value = selectedcustomer.value?.co_id === c.co_id ? null : c;

            choosingcustomer.value = false
        };

        const addpaymenttoorder = (payment) => {
            addedpayments.value.push({
                'pay': payment,
                'reference': '',
                'amount': 0
            })
        }
        const removepayment = (index) => {
            addedpayments.value.splice(index, 1)
        }

        const handleactiveproduct = (p) => {
            if (p.item_quantity == 0) {
                notify('error', `The item ${p.item_name} is out of stock`)
                activeproduct.value = null
                return;
            }
            activeproduct.value = activeproduct.value?.item_id === p.item_id ? null : p;
            qty.value = 1;
            $('#qty').focus();
        };

        const addproduct = () => {
            if (!qty.value) {
                notify('error', 'Please enter quantity')
                return;
            }

            if(qty.value > activeproduct.value.item_quantity){
                notify('error', `you can not add more than ${activeproduct.value.item_quantity} to the cart`)
                return
            }
            const citem = cart.value.find(item => item.product.item_id === activeproduct.value.item_id);

            if (citem) {

                const finalqty = parseFloat(citem.qty) + parseFloat(qty.value);
                if(finalqty > citem.product.item_quantity){
                    notify('error', `you can not add more than ${citem.product.item_quantity} to the cart`)
                    return
                }
                citem.qty = finalqty;

                const newentrytotal = parseFloat(qty.value) * parseFloat(citem.itemprice);
                citem.total = parseFloat(citem.total) + parseFloat(newentrytotal);
            } else {
                const obj = {
                    product: activeproduct.value,
                    qty: qty.value,
                    total: itemtotal.value,
                    itemprice: itemprice.value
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
                citem.total = parseFloat(citem.total) - parseFloat(citem.itemprice);
            } else {
                toast.add({ severity: 'error', summary: 'Error', detail: "You can't reduce any further", life: 3000 });
        }
        };

        const incrementproduct = (index) => {
            const citem = cart.value[index];
            if(citem.qty < citem.product.item_quantity){
                citem.qty = parseFloat(citem.qty) + 1;
                citem.total = parseFloat(citem.total) + parseFloat(citem.itemprice);
            }else{
                notify('error', 'You can\'t increase any further');
            }

        };

        const placeOrder = () => {

            if (cart.value.length === 0) {
                notify('error', 'Please add a product')
                return;
            }
           
            if(!selectedchannel.value){
                notify('error', 'Please select an order channel')
                return;
            } 

            cart.value.forEach(item => {
                if(item.product.item_quantity < item.qty){
                    notify('error', `The item ${item.product.item_name} in your cart is more than the available stock`)
                    
                    return
                }
            });

            

            const data = {
                sale: true,
                customer_id: selectedcustomer.value?.co_id || 0,
                cart: cart.value,
                discountpercent: discountpercentcheck.value,
                discountvalue: discountvalue.value,
                discounttotal: discounttotal.value,
                grandtotal: total.value,
                netAmount: netAmount.value,
                deliveryfee: deliveryfee.value,
                note: note.value,
                addedpayments: addedpayments.value,
                channel: selectedchannel.value
            };

            placingorder.value = true;


            $.ajax({
                url:'postfolder/salesOperations.php',
                type: 'POST',
                data: data,
                dataType:'json',
                success: function(donnee,statut){

                    ss(donnee)

                    if(donnee.status){
                        location.href = 'receipt.php?sa_id='+donnee.salesId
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
            selectedcustomer.value = null;
            discountpercentcheck.value = false;
            discountvalue.value = null;
            note.value = '';
            addedpayments.value = [];
            deliveryfee.value = 0;
            selectedchannel.value = null
        }

    // Functions End

    
    fetch("postfolder/salesOperations.php?init=1")
        .then(response => response.json())
        .then(data => {
            products.value = productslist.value = data. products
            customers.value = customerslist.value = data.customers
            payment_methods.value = data.payment_methods
            options.value = data.config
            channels.value = data.channels
        });
    
    createApp({
        setup() {
            return {
                cart, products, productslist, customers, customerslist, productsearch, customersearch, qty, discountpercentcheck, discountvalue, note, activeproduct, cartproductselected, selectedcustomer, itemprice, itemtotal, total, discounttotal, netAmount, placingorder, payment_methods, addedpayments, paymentsmethodsleft, paymentsadded, deliveryfee, computedAmount, options, choosingcustomer, channels, selectedchannel,

                addproduct, decrementproduct, incrementproduct, cartproductselect, cartproductremove, clearlist, handleactiveproduct, placeOrder, addpaymenttoorder, removepayment, cancelorder, selectcustomertray, handlecustomerselect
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