<?php
    session_start();
    if(!isset($_SESSION['ID'])){
        header('location:../index.php');
        exit;
    }


        
    include('../postfolder/connexion.php');

    logActivity($bdd,$_SESSION['ID'], 'Open order details', 'User', 'Order', htmlspecialchars($_GET['sa_id']));

    $reqOrder = $bdd->prepare('SELECT 
            * 
        FROM sales sa LEFT JOIN customers co ON co_id = sa.sa_customer
        LEFT JOIN order_channels oc ON oc.id = sa.sa_type
        WHERE sa_id = ?');
    $reqOrder->execute(array(htmlspecialchars($_GET['sa_id'])));
    $reqOrderResult = $reqOrder->fetch();

    $reqAddress = $bdd->prepare('SELECT 
            *
        FROM order_address  WHERE oa_sale_id = ?');
    $reqAddress->execute(array(htmlspecialchars($_GET['sa_id'])));
    $reqAddressResult = $reqAddress->fetch();


    $reqPayment = $bdd->prepare('SELECT * FROM sale_payment_method LEFT JOIN payment_methods pm ON payment_method_id = pm.id WHERE sale_id = ?');
    $reqPayment->execute(array(htmlspecialchars($_GET['sa_id'])));
    $reqPaymentResult = $reqPayment->fetchAll();

    $reqProducts = $bdd->prepare('SELECT 
            *
        FROM salesitem LEFT JOIN item ON sa_item_id = item_id WHERE sa_id = ?');
    $reqProducts->execute(array(htmlspecialchars($_GET['sa_id'])));
    $reqProductsResult = $reqProducts->fetchAll();

    $onlineStatus = "N/A";
    if($reqOrderResult['sa_cancelled'] == "Y"){
        $onlineStatus = "Cancelled";
    }
    if($reqOrderResult['sa_online_id'] && $reqOrderResult['sa_status']){
        $onlineStatus = "Complete";
    }else if($reqOrderResult['sa_online_id'] && !$reqOrderResult['sa_status']){
        $onlineStatus = "Pending";
    }

?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Order <?= $reqOrderResult['sa_id'] ?></title>
<style>
	
	#iSearchResult{
		display:block;
	}
	
	#gen{
		font-size: 90%;
	}
    
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>
    <div id='app'>

        <div class="d-flex justify-content-between">
            <h3>Order #<?= $reqOrderResult['sa_id'] ?></h3>

            <div>
                <?php  
                    if($reqOrderResult['sa_online_id'] > 0 && $reqOrderResult['sa_status'] < 1){ ?>
                        <button 
                            class="btn btn-primary text-white mb-3 me-3" 
                            @click="processingorder = true"
                            >
                            Procees order 
                        </button>
                <?php } ?>

                <a href="../includes/order_invoice.php?sa_id=<?= $reqOrderResult['sa_id'] ?>">
                    <button 
                        class="btn btn-primary text-white mb-3 "
                        >
                        <i class="bi bi-download"></i>
                        Invoice
                    </button>
                </a>

                

            </div>
        </div>

    	<div>
            <div class="bg-white p-3 mb-3">
                <h4 class="mb-3">Order Info</h4>
                <div class="row">
                    <div class="col-6">
                        <p><b>Created At:</b> <?= aDateU($reqOrderResult['sa_date']) ?> <?= $reqOrderResult['sa_time'] ?></p>
                        <p><b>Total Quantity :</b> <?= $reqOrderResult['sa_totalQtyAffected'] ?></p>
                        <p><b>Gross Total :</b> <?= $reqOrderResult['grandtotal'] ?></p>
                        
                        <p><b>Gross Total :</b> <?= $reqOrderResult['grandtotal'] ?></p>
                        <p><b>Discount:</b> <?= $reqOrderResult['discount'] ?></p>
                        <p><b>Delivery Fee:</b> <?= $reqOrderResult['sa_delivery'] ?></p>
                        <?php if($reqOrderResult['sa_cancelled'] == 'Y'): ?>
                            <p>
                                <b>Cancelled?:</b> 
                                Yes 
                                <i 
                                    class="bi bi-info-circle fs-5" 
                                    tabindex="0"
                                    data-bs-trigger="focus"
                                    data-bs-container="body" 
                                    data-bs-toggle="popover" 
                                    data-bs-title="Cancellation reason" 
                                    data-bs-placement="right" 
                                    data-bs-content="<?= $reqOrderResult['sa_cancellationreason'] ?>"> 
                                </i>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="col-6">
                        <p><b>Created_by:</b> <?= $reqOrderResult['sa_s_ID'] ?></p>
                        <p><b>Channel:</b> <?= $reqOrderResult['name'] ?></p>
                        <p><b>Net amount :</b> <?= $reqOrderResult['sa_totalPrice'] ?></p>
                        
                        <p><b>Raw discount :</b> <?= $reqOrderResult['discountvalue'] ?> <?= $reqOrderResult['discountPercentage'] ? '%':''  ?></p>
                        <p><b>Note :</b> <?= $reqOrderResult['note'] ?></p>
                        <p><b>Online status :</b> <?= $onlineStatus ?></p>
                    </div>
                </div>
            </div>


            <div class="mb-3">
                <?php
                    if($reqOrderResult['sa_online_id']){ ?>
                        <div class="bg-white p-3">
                            <h4 class="mb-3">Online Info</h4>
                            <div class="row">
                                <div class="col-6">
                                    <p><b>Order ID:</b> <?= $reqOrderResult['sa_online_id'] ?></p>
                                    <p><b>Online payment method :</b> <?= $reqOrderResult['sa_online_payment_method'] == 'cod' ? "Payment on Delivery" : "Online Paid"  ?></p>
                                </div>
                                
                            </div>
                        </div>
                    <?php }
                ?>
            </div>

            <div class="mb-3">
                <?php
                    if($reqOrderResult['sa_customer']){ ?>
                        <div class="bg-white p-3">
                            <h4 class="mb-3">Customer Info</h4>
                            <div class="row">
                                <div class="col-6">
                                    <p><b>Name:</b> <?= $reqOrderResult['co_name'] ?></p>
                                    <p><b>Phone:</b> <?= $reqOrderResult['co_contact'] ?></p>
                                </div>
                                <div class="col-6">
                                    <p><b>Gender:</b> <?= $reqOrderResult['co_gender'] ?></p>
                                    <p><b>Created_at:</b> <?= afDate($reqOrderResult['co_creation_date']) ?></p>
                                </div>
                            </div>
                        </div>
                    <?php }
                ?>
            </div>

            <div class="mb-3">
                <?php
                    if($reqAddress->rowCount()){ ?>
                        <div class="bg-white p-3">
                            <h4 class="mb-3">Order Address</h4>
                            <div class="row">
                                <div class="col-6">
                                    <p><b>Phone:</b> <?= $reqAddressResult['oa_phone'] ?></p>
                                    <p><b>Address 1:</b> <?= $reqAddressResult['oa_address1'] ?></p>
                                    <p><b>Address 2:</b> <?= $reqAddressResult['oa_address2'] ?></p>
                                    
                                </div>
                                <div class="col-6">
                                    <p><b>Email:</b> <?= $reqAddressResult['oa_email'] ?></p>
                                    <p><b>City:</b> <?= $reqAddressResult['oa_city'] ?></p>
                                    <p><b>Company:</b> <?= $reqAddressResult['oa_company'] ?></p>
                                </div>
                            </div>
                        </div>
                    <?php }
                ?>
            </div>
            
            <div class="bg-white p-3 mb-3">
                <h4 class="mb-3">Payment</h4>
                <div class="mb-3 row fw-bold">
                    <strong class="col-3"> Payment Method</strong>
                    <span class="col-2"> Amount</span>
                    <span class="col-3"> Reference</span>
                </div>
                <?php  
                    foreach($reqPaymentResult as $payment){
                        ?>
                        <div class="mb-3 row">
                            <span class="col-3"> <?= $payment['name'] ?></span>
                            <span class="col-2"> <?= $payment['amount'] ?></span>
                            <span class="col-3"> <?= $payment['reference'] ?></span>
                        </div>
                    <?php }
                ?>
            </div>

            <div class="bg-white p-3 mb-3">
                <h4 class="mb-3">Products</h4>
                <div class="mb-3 row fw-bold">
                    <strong class="col-2">Product ID</strong>
                    <strong class="col-4">Product Name</strong>
                    
                    <span class="col-2"> Unit Price</span>
                    <span class="col-2"> Quantity</span>
                    <span class="col-2"> Total Price</span>
                </div>
                <?php  
                    foreach($reqProductsResult as $product){
                        ?>
                        <div class="mb-3 row">
                            <span class="col-2"> <?= $product['item_id'] ?></span>
                            <span class="col-4"> <?= $product['item_name'] ?></span>
                            <span class="col-2"> <?= $product['unit_price'] ?></span>
                            <span class="col-2"> <?= $product['saI_quantity'] ?></span>
                            <span class="col-2"> <?= $product['total_price'] ?></span>
                        </div>
                    <?php }
                ?>
            </div>
        </div>

        <div id="orderProcessingModal" class="cmodal" v-if="processingorder">
            <div class="cmodal-content cmodal-lg">
                <span class="cclose" @click="processingorder = false">&times;</span>

                <div class="cmodal-header">
                    <h3>Order Processing</h3>
                </div>

                <div>

                    Are you sure you want to complete this order?

                    <div class="p-2 mt-2 col border rounded" v-if="online_payment_method == 'cod'">
                        <div class="text-center d-flex flex-wrap gap-1 mb-2">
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
                            <div class="row p-2 gap-2">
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
                        </div>

                        <div class="d-flex justify-content-between mt-2">
                            <span class="font-medium">Total:</span>
                            <span>{{ total }}</span>
                        </div>
                        <div
                            v-if="total"
                            class="mt-2 d-flex justify-content-between"
                            :class="[computedAmount > 0 ? 'text-danger' : 'text-success']"
                        >
                            <span class="font-medium">To Complete:</span>
                            <span>{{ computedAmount }}</span>
                        </div>
                        
                    </div>

                        
                    
                </div>

                <div class="cmodal-footer">
                    <button 
                        class="btn btn-secondary btn-sm cmodal-cancel"
                        @click="processingorder = false"
                        type="button">
                            Close
                    </button>
                    <button 
                        id="completeorder"
                        @click="completeorder"
                        :disabled="savingorder"
                        class="btn btn-danger btn-sm" >

                            <span 
                                class="spinner-border spinner-border-sm" 
                                
                                v-if="savingorder"  
                                aria-hidden="true"></span>
                            Confirm
                    </button>
                </div>
            </div>
        </div>

        <div id="orderCancelModal" class="cmodal" v-if="cancellorder">
            <div class="cmodal-content cmodal-lg">
                <span class="cclose" @click="cancellorder = false">&times;</span>

                <div class="cmodal-header">
                    <h3>Order Cancellation</h3>
                </div>

                <div>

                    Are you sure you want to cancel this order?

                </div>

                <div class="cmodal-footer">
                    <button 
                        class="btn btn-secondary btn-sm cmodal-cancel"
                        @click="cancellorder = false"
                        type="button">
                            Close
                    </button>
                    <button 
                        id="cancelorder"
                        @click="cancelorder"
                        :disabled="cancellingorder"
                        class="btn btn-danger btn-sm" >

                            <span 
                                class="spinner-border spinner-border-sm" 
                                
                                v-if="cancellingorder"  
                                aria-hidden="true"></span>
                            Confirm
                    </button>
                </div>
            </div>
        </div>

    </div>
	 
</section>	
<?php include('../admin/footer.php');?>

<script src="../js/bootstrap5.bundle.min.js"></script>
<script src="../js/popper.min.js" ></script>
<script src="../js/vue.global.js"> </script>
<script type="text/javascript">

    $(document).ready(function(){
        const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]')
        const popoverList = [...popoverTriggerList].map(popoverTriggerEl => new bootstrap.Popover(popoverTriggerEl))
    })
	const { createApp, ref, computed, reactive, onMounted, watch } = Vue;

    const order_id = ref(<?= json_encode($reqOrderResult['sa_id'])?>)
    const total = ref(<?= json_encode($reqOrderResult['grandtotal'])?>)
    const online_payment_method = ref(<?= json_encode($reqOrderResult['sa_online_payment_method'])?>)
    const processingorder = ref(false)
    const cancellorder = ref(false)
    const savingorder = ref(false)
    const cancellingorder = ref(false)
    const payment_methods = ref([]);

    let addedpayments = ref([]);
    let paymentsmethodsleft = ref([])
    let paymentsadded = ref()

    const payAmount = computed(() => addedpayments.value.reduce((a, b) => a + b.amount, 0));

    const computedAmount = computed(() => total.value ? (total.value - payAmount.value).toFixed(2) : payAmount.value);

    paymentsmethodsleft = computed(() => payment_methods.value.filter((payment) => !addedpayments.value.map((pay) => pay.pay.id).includes(payment.id)))
        
    paymentsadded = computed(() => addedpayments.value.map((i) => i.pay).flat())

    fetch("postfolder/salesOperations.php?init=1")
        .then(response => response.json())
        .then(data => {
            payment_methods.value = data.payment_methods
        });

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

    const cancelorder = () => {
         
        const data = {
            ordercancelling: 'ok',
            order_id: order_id.value,
        };

        cancellingorder.value = true

        $.ajax({
            url:'postfolder/salesOperations.php',
            type: 'POST',
            data: data,
            dataType:'json',
            success: function(donnee,statut){

                if(!donnee.result){
                    notify('error', 'This order cannot be cancelled')
                }else{
                    notify('success', 'Order cancelled successfully', function(){
                        location.reload()
                    })
                }
  
            },
            error:function(donnee){
                cancellingorder.value = false
            }
        })
    };

    const completeorder = () => {
         
        const data = {
            onlinesalesprocessing: 'ok',
            order_id: order_id.value,
            addedpayments: addedpayments.value
        };

        savingorder.value = true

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
                    if(donnee.message == "No order found"){
                        notify('error', 'No order available to be processed')
                    }else{
                        notify('error', 'Something went wrong')
                    }
                    savingorder.value = false
                    
                }
            },
            error:function(donnee){
                savingorder.value = false
                ss(donnee)
            }
        })
    };

    createApp({
        setup() {
            return {
                order_id, processingorder, savingorder, addedpayments, paymentsmethodsleft, paymentsadded, paymentsmethodsleft, total, online_payment_method, cancellorder, cancellingorder,

                computedAmount, 

                completeorder, addpaymenttoorder, removepayment, cancelorder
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