<?php
    session_start();
    if(!isset($_SESSION['username'])){
        header('location:../index.php');
        exit;
    }
        
    include('../postfolder/connexion.php');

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

    $reqPayment = $bdd->prepare('SELECT *, spm.id as spm_id FROM sale_payment_method spm LEFT JOIN payment_methods pm ON payment_method_id = pm.id WHERE sale_id = ?');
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
    i{
        cursor: pointer;
        transition: .2s;
        display: inline-block;
    }
    i:active{
        transform: scale(1.05);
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

                <a href="salesDetails.php?sa_id=<?= $reqOrderResult['sa_id'] ?>">
                    <button 
                        class="btn btn-info text-white mb-3 me-3 "
                        >
                        <i class="bi bi-printer"></i>
                        Print
                    </button>
                </a>

                <a href="../includes/order_invoice.php?sa_id=<?= $reqOrderResult['sa_id'] ?>">
                    <button 
                        class="btn btn-primary text-white mb-3 me-3 "
                        >
                        <i class="bi bi-download"></i>
                        Invoice
                    </button>
                </a>
                <?php  
                    if($reqOrderResult['sa_cancelled'] != 'Y'){ ?>
                        <button 
                            class="btn btn-danger text-white mb-3 " 
                            @click="cancellorder = true"
                            >
                            Cancel order
                        </button>
                <?php } ?>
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
                        <?php
                            if($reqOrderResult['sa_online_payment_method']) {
                                ?>
                                <p>
                                    <b>Online payment method :</b>
                                    <?php
                                    echo $reqOrderResult['sa_online_payment_method'] == 'cod' ? "Payment on Delivery" : "Online Paid";
                                    ?>
                                </p>
                            <?php }
                        ?>
                        <p><b>Raw discount :</b> <?= $reqOrderResult['discountvalue'] ?> <?= $reqOrderResult['discountPercentage'] ? '%':''  ?></p>
                        <p><b>Note :</b> <?= $reqOrderResult['note'] ?></p>

                        <p><b>Online Status :</b> <?= $onlineStatus ?></p>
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
                            <?php if($payment['name'] == 'Late Payment'): ?>
                                <?php if($payment['completed']): ?>
                                    <span class="col-2 "> 
                                        <span class="badge bg-success">Paid</span>
                                    </span>
                                <?php else: ?>
                                    <span class="col-2"> 
                                        <span class="badge bg-secondary">Pending</span>
                                    </span> 
                                    <span class="col-2">
                                        <button 
                                            class=" btn btn-sm btn-danger"
                                            @click="completeLatePayment(<?= $payment['spm_id'] ?>)">Complete</button>
                                    </span>
                                    
                                <?php endif; ?>
                            <?php endif; ?>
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

            <div id="orderCancelModal" class="cmodal" v-if="cancellorder">
                <div class="cmodal-content cmodal-lg">
                    <span class="cclose" @click="cancellorder = false">&times;</span>

                    <div class="cmodal-header">
                        <h3>Order Cancellation</h3>
                    </div>

                    <div>

                        Are you sure you want to cancel this order?

                        <div>
                            <textarea 
                                placeholder="Type the reason for the cancellation" 
                                type="text" 
                                v-model="cancellationreason"
                                class="form-control mt-1" 
                                rows="3"></textarea>
                        </div>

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
                            :disabled="cancellingorder || !cancellationreason.trim().length"
                            class="btn btn-danger btn-sm" >

                                <span 
                                    class="spinner-border spinner-border-sm" 
                                    
                                    v-if="cancellingorder"  
                                    aria-hidden="true"
                                    ></span>
                                Confirm
                        </button>
                    </div>
                </div>
            </div>

            <div id="latePCompletionModal" class="cmodal" v-if="completingLatePayment">
                <div class="cmodal-content cmodal-lg">
                    <span class="cclose" @click="completingLatePayment = false">&times;</span>

                    <div class="cmodal-header">
                        <h3>Late payment completion</h3>
                    </div>

                    <div>
                        Are you sure you want to complete this payment?
                    </div>

                    <div class="cmodal-footer">
                        <button 
                            class="btn btn-secondary btn-sm cmodal-cancel"
                            @click="completingLatePayment = false"
                            type="button">
                                Close
                        </button>
                        <button 
                            id="cancelorder"
                            @click="completeLP"
                            :disabled="completingLP"
                            class="btn btn-danger btn-sm" >

                                <span 
                                    class="spinner-border spinner-border-sm" 
                                    
                                    v-if="completingLP"  
                                    aria-hidden="true"
                                    ></span>
                                Confirm
                        </button>
                    </div>
                </div>
            </div>

        </div>
	
	
	</div>
    
</section>	
<?php include('footer.php');?>
<script src="../js/bootstrap5.bundle.min.js"></script>
<script src="../js/vue.global.js"> </script>
<script src="../js/popper.min.js" ></script>
<script type="text/javascript">

    $(document).ready(function(){
        const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]')
        const popoverList = [...popoverTriggerList].map(popoverTriggerEl => new bootstrap.Popover(popoverTriggerEl))
    })

    const { createApp, ref, computed, reactive, onMounted, watch } = Vue;
	
    const order_id = ref(<?= json_encode($reqOrderResult['sa_id'])?>)
    const cancellorder = ref(false)
    const cancellingorder = ref(false)
    const cancellationreason = ref('')
    const completingLatePayment = ref(false)
    const latePaymentID = ref()

    const completingLP = ref(false)

    const completeLatePayment = (spm_id) => {
        latePaymentID.value = spm_id

        completingLatePayment.value =  true
    }
    const cancelorder = () => {
         
        const data = {
            ordercancelling: 'ok',
            order_id: order_id.value,
            cancellationreason: cancellationreason.value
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

    const completeLP = () => {

        const data = {
            completeLP: 'ok',
            spm_id: latePaymentID.value
        };

        completingLP.value = true

        $.ajax({
            url:'postfolder/salesOperations.php',
            type: 'POST',
            data: data,
            dataType:'text',
            success: function(donnee,statut){

                if(donnee.trim() == 'ok'){
                    notify('success', 'Late payment completed', function(){
                        location.reload()
                    })
                }else{
                    notify('error', 'Something went wrong. Try again later')
                    completingLP.value = false
                }
  
            },
            error:function(donnee){
                completingLP.value = false
            }
        })
    }

    createApp({
        setup() {
            return {
                order_id,  cancellorder, cancellingorder, cancellationreason, completingLatePayment, completingLP,

                cancelorder, completeLP, completeLatePayment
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