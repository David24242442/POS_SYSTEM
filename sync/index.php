<?php
session_start();
$apiurl = "https://rainmikegeneralbeauty.com/";
include('/home/rainmike/public_html/postfolder/connexion.php');

// $apiurl = "https://rainmikepos.com/shop.rainmikepos.com/";
// include('../postfolder/connexion.php');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


//logActivity($bdd,$_SESSION['ID'], 'Open synchronization', 'User', 'Sync');

	//categories sync start

		$reqC = $bdd->query('SELECT cat_id FROM itemcategory ORDER BY cat_id DESC LIMIT 1');
		$reqqC = $reqC->fetch();

		if($reqC->rowCount()) $catid = $reqqC['cat_id'];
		else $catid = 0;


		$url = $apiurl."wp-json/myapi/v1/categories?min_id=".$catid;

		$ch = curl_init($url);

		// Set cURL options
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
		    "Content-Type: application/json",
		]);
		// curl_setopt($ch, CURLOPT_POST, true);
		// curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

		$response = curl_exec($ch);

		if (curl_errno($ch)) {
		    
		} else {
		    $data = json_decode($response, true);

		 	try {
			    // Enable SQL error reporting
			    $bdd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

			    // Prepare insert query
			    $stmt = $bdd->prepare("
			        INSERT INTO itemcategory (cat_id, icId, iCName)
			        VALUES (:cat_id, :icId, :iCName)
			    ");

			    // Loop through and insert
			    foreach ($data as $row) {
			        $stmt->execute([
			            ':cat_id' => $row['id'],      // Assuming cat_id = id
			            ':icId'   => $row['slug'],    // Assuming icId = slug
			            ':iCName' => $row['name'],    // Assuming iCName = name
			        ]);
			    }

			    echo count($data)." - Categories inserted successfully!  <br>";

			} catch (PDOException $e) {
			    echo "Error: " . $e->getMessage();
			}
		}

		curl_close($ch);
	// categories sync start end

	//Product sync start
		$reqitem = $bdd->query('SELECT item_id FROM item ORDER BY item_id DESC LIMIT 1');
		$reqqitem = $reqitem->fetch();

		if($reqitem->rowCount()) $iditem = $reqqitem['item_id'];
		else $iditem = 0;

		

		$url = $apiurl."wp-json/myapi/v1/products?min_id=".$iditem;

		$ch = curl_init($url);

		// Set cURL options
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
		    "Content-Type: application/json",
		]);
		// curl_setopt($ch, CURLOPT_POST, true);
		// curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

		$response = curl_exec($ch);

		if (curl_errno($ch)) {
		    
		} else {
			$data = json_decode($response, true);
			
			try {
				    
			    $stmt = $bdd->prepare("
			        INSERT IGNORE INTO item (
			            item_id, item_name, item_price, item_buy_price, item_quantity, item_disabled, 
			            item_barcode, item_icId, isbv, bv_item_id, bv_qty, item_isstockable, 
			            item_threshold, user_id, created_at, updated_at, item_expiry
			        ) VALUES (
			            :item_id, :item_name, :item_price, :item_buy_price, :item_quantity, :item_disabled, 
			            :item_barcode, :item_icId, :isbv, :bv_item_id, :bv_qty, :item_isstockable, 
			            :item_threshold, :user_id, :created_at, :updated_at, :item_expiry
			        )
			        
			    ");

			    foreach ($data as $row) {
			        $stmt->execute([
			            ':item_id'         => $row['id'],
			            ':item_name'       => $row['name'],
			            ':item_price'      => $row['price'],
			            ':item_buy_price'  => 0,
			            ':item_quantity'   => $row['stock_quantity'],
			            ':item_disabled'   => 0,
			            ':item_barcode'    => '',
			            ':item_icId'       => $row['categories'],
			            ':isbv'            => 0,
			            ':bv_item_id'      => 0,
			            ':bv_qty'          => 0,
			            ':item_isstockable'=> 1,
			            ':item_threshold'  => 0,
			            ':user_id'         => 0,
			            ':created_at'      => $row['date_created'],
			            ':updated_at'      => $row['date_modified'],
			            ':item_expiry'     => null
			        ]);
			    } 

			    echo count($data)." - products inserted successfully <br>"; 
			} catch (PDOException $e) {
			    echo "Error: " . $e->getMessage();
			}
		}

		curl_close($ch);
	//Product sync end

	//Customer sync Start
		$reqcust = $bdd->query('SELECT online_id FROM customers WHERE online_id > 0 ORDER BY online_id DESC LIMIT 1');
		$reqqcust = $reqcust->fetch();

		if($reqcust->rowCount()) $idcust = $reqqcust['online_id'];
		else $idcust = 0;

		$url = $apiurl."wp-json/myapi/v1/customers?min_id=".$idcust;

		$ch = curl_init($url);

		// Set cURL options
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
		    "Content-Type: application/json",
		]);
		// curl_setopt($ch, CURLOPT_POST, true);
		// curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

		$response = curl_exec($ch);

		if (curl_errno($ch)) {
		    
		} else {
			$data = json_decode($response, true);

			try {
			    
			    $stmt = $bdd->prepare("
			        INSERT IGNORE INTO customers (
			            co_gender, co_updated_at, co_dob, co_status, co_note, 
			            online_id, co_name, co_contact, co_location, co_creation_date, 
			            co_stopsms, co_user_id
			        ) VALUES (
			            :co_gender, :co_updated_at, :co_dob, :co_status, :co_note, 
			            :online_id, :co_name, :co_contact, :co_location, :co_creation_date, 
			            :co_stopsms, :co_user_id
			        )
			    ");

			    foreach ($data as $row) {
			        $stmt->execute([
			            ':co_gender'        => null,                
			            ':co_updated_at'    => $row['date_created'],
			            ':co_dob'           => null,                
			            ':co_status'        => 1,                   
			            ':co_note'          => null,
			            ':online_id'        => $row['id'],
			            ':co_name'          => $row['display_name'],
			            ':co_contact'       => $row['phone'],
			            ':co_location'      => null,                     
			            ':co_creation_date' => $row['date_created'],
			            ':co_stopsms'       => 0,                        
			            ':co_user_id'       => 1                         
			        ]);
			    }

			    echo count($data)." - Customer inserted successfully <br>";
			} catch (PDOException $e) {
			    echo "Error: " . $e->getMessage();
			}

		}

		curl_close($ch);
	//Customer sync end


	//Order Sync start

		$reqord = $bdd->query('SELECT sa_online_id FROM sales WHERE sa_online_id > 0 ORDER BY sa_online_id DESC LIMIT 1');
		$reqqord = $reqord->fetch();

		if($reqord->rowCount()) $idord = $reqqord['sa_online_id'];
		else $idord = 0;


		$url = $apiurl."wp-json/myapi/v1/orders?min_id=".$idord;

		$ch = curl_init($url);

		// Set cURL options
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
		    "Content-Type: application/json",
		]);
		// curl_setopt($ch, CURLOPT_POST, true);
		// curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

		$response = curl_exec($ch);

		if (curl_errno($ch)) {
		    

		} else {

			$data = json_decode($response, true);

			

			$checkCustomer = $bdd->prepare("SELECT co_id FROM customers WHERE co_contact = :phone LIMIT 1");

			$insertCustomer = $bdd->prepare("
		        INSERT IGNORE INTO customers (
		            co_gender, co_updated_at, co_dob, co_status, co_note,
		             co_name, co_contact, co_location, co_creation_date,
		            co_stopsms, co_user_id
		        ) VALUES (
		            NULL, :updated_at, NULL, 1, NULL,
		             :co_name, :co_contact, :co_location, :created_at,
		            0, 1
		        )
		    ");

		    $insertOrder = $bdd->prepare("
		        INSERT IGNORE INTO sales (
		            sa_itemQuantity, sa_totalQtyAffected, sa_totalPrice,
		            sa_totalSalesBuyingCost, sa_s_ID, discountPercentage, sa_date,
		            sa_time, payment_method, ref, sa_cancelled, sa_delivery, commentNb,
		            sa_customer, discount, discountvalue, grandtotal, note, sa_type, sa_online_id, sa_online_payment_method
		        ) VALUES (
		            :qty, :qtyAffected, :totalPrice,
		            :buyingCost, :sid, :discountPercent, :date,
		            :time, :payment_method, :ref, 0, :delivery, NULL,
		            :customer_id, :discount, :discountvalue, :grandtotal, NULL, 4, :sa_online_id, :sa_online_payment_method
		        )
		    ");

		    $insertOrderItem = $bdd->prepare("
		        INSERT IGNORE INTO salesitem (
		             sa_id, sa_item_id, unit_price, total_price,
		            unit_buy_price, saI_quantity, saI_affectedstock, saI_returned
		        ) VALUES (
		             :sa_id, :product_id, :unit_price, :total_price,
		            :unit_buy_price, :qty, :qty, 0
		        )
		    ");
		    	

		    $insertOrderAddress = $bdd->prepare("
		        INSERT INTO order_address (
		            oa_address1, oa_address2, oa_email, oa_phone, oa_sale_id, oa_created_at, oa_city, oa_company
		        ) VALUES (
		            :oa_address1, :oa_address2, :oa_email, :oa_phone, :oa_sale_id, NOW(), :oa_city, :oa_company
		        )
		    ");


		    foreach ($data as $o) {

		    	// -------------------------------------------
		        // 1. DETERMINE CUSTOMER
		        // -------------------------------------------
		        $customerEmail = null;
		        $customerName  = null;
		        $customerCity  = null;

		        if (!empty($o['customer']) && $o['customer_id'] != 0) {
		            // Registered customer
		            $customercontact = $o['customer']['phone'];
		            $customerName  = $o['customer']['first_name'] . " " . $o['customer']['last_name'];
		            $customerCity  = $o['billing']['city'];
		            $customerID    = $o['customer']['id'];

		        } else {
		            // Guest customer - use billing
		            $customercontact = $o['billing']['phone'];
		            $customerName  = $o['billing']['first_name'] . " " . $o['billing']['last_name'];
		            $customerCity  = $o['billing']['city'];
		        }

		        
		        $checkCustomer->execute([':phone' => $customercontact]);
		        $customerExists = $checkCustomer->fetchColumn();

		        if (!$customerExists) {
		            // INSERT CUSTOMER
		            $insertCustomer->execute([
		                ':co_name'      => $customerName,
		                ':co_contact'   => $customercontact,
		                ':co_location'  => $customerCity,
		                ':created_at'   => $o['date_created'],
		                ':updated_at'   => $o['date_modified']
		            ]);
		            $customerID = $bdd->lastInsertId();
		            
		        }else{
		        	$customerID = $customerExists;
		        }

		        $totalQuantity = array_sum(array_column($o['line_items'], 'quantity'));

		        $insertOrder->execute([
		            ':sa_online_id'    => $o['id'],
		            ':qty'             => $totalQuantity,
		            ':qtyAffected'     => $totalQuantity,
		            ':totalPrice'      => $o['total'],
		            ':buyingCost'      => 0,
		            ':sid'             => 0,
		            ':discountPercent' => 0,
		            ':date'            => date('Y-m-d', strtotime($o['date_created'])),
		            ':time'            => date('H:i:s', strtotime($o['date_created'])),
		            ':payment_method'  => $o['payment_method'],
		            ':ref'             => '',
		            ':delivery'        => $o['shipping_total'],
		            ':customer_id'     => $customerID,
		            ':discount'        => $o['discount_total'],
		            ':discountvalue'   => $o['discount_total'],
		            ':grandtotal'      => $o['total'],
		            ':sa_online_payment_method' => $o['payment_method']
		        ]);

		        $order_id = $bdd->lastInsertId();

		        // -------------------------------------------
		        // 4. INSERT ORDER ITEMS
		        // -------------------------------------------
		        foreach ($o['line_items'] as $i) {

		            $insertOrderItem->execute([
		                ':sa_id'         => $order_id,
		                ':product_id'    => $i['product_id'],
		                ':unit_price'    => $i['subtotal'] / $i['quantity'],
		                ':total_price'   => $i['total'],
		                ':unit_buy_price'=> 0,
		                ':qty'           => $i['quantity'],	
		            ]);

	            	$rq = $bdd->prepare('UPDATE item SET item_quantity = item_quantity - ?,  updated_at = NOW() WHERE item_id = ?');
					$rq->execute(array($i['quantity'],$i['product_id']));

		        }

		        // -------------------------------------------
		        // 4. INSERT ORDER ADDRESS
		        // -------------------------------------------

		        
		        $insertOrderAddress->execute([
		            ':oa_address1'    => $o['billing']['address_1'],
		            ':oa_address2'    => $o['billing']['address_2'],
		            ':oa_email'       => $o['billing']['email'],
		            ':oa_phone'       => $o['billing']['phone'],
		            ':oa_sale_id'     => $order_id,
		            ':oa_city'        => $o['billing']['city'],
		            ':oa_company' 	  => $o['billing']['company'],
		        ]);

		        $order_id = $bdd->lastInsertId();

		    }

		    echo count($data)." - Orders inserted successfully <br>";
		}
	//Order Sync end


	//Update product start

		$rLast = $bdd->query("SELECT sync_last_time FROM synctime WHERE sync_id = 1");
		$rrLast = $rLast->fetch();

		$r = $bdd->query("UPDATE synctime SET sync_last_time = NOW() WHERE sync_id = 1");


		$last_sync =  $rrLast['sync_last_time'];

		$updatedProduct = $bdd->prepare("SELECT item_id, item_price, item_quantity, item_disabled, item_icId FROM item WHERE updated_at > ? ");
		$updatedProduct->execute(array(htmlspecialchars($last_sync)));

		$products = $updatedProduct->fetchAll();

		$productobject = [];

		foreach ($products as $product) {
			$stock_status = "instock";


			if($product['item_disabled']){
				$stock_status = "outofstock";
			}else{
				if($product['item_quantity'] == 0) $stock_status = "outofstock";
			}
			array_push($productobject, [
				"id" => $product['item_id'],
				"regular_price" => $product['item_price'],
				"stock_quantity" => $product['item_quantity'],
				"manage_stock" => true,
				"stock_status" => ($stock_status == "instock" ? "draft" : "publish")
			]);
		}

		$url = $apiurl."wp-json/wc/v3/products/batch";

		$data = [
		    "update" => $productobject
		];

		$payload = json_encode($data);

		$ch = curl_init($url);

		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
		curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
		curl_setopt($ch, CURLOPT_USERPWD, 'rainAdmin:wAqGR_$z]N&J4e=w');   
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
		    "Content-Type: application/json"
		]);

		$response = curl_exec($ch);

		curl_close($ch);

		echo count($products)." - Inventory synchorinized successfully!  <br>";
	//Update stock end

	//Delete product start

		
		$last_sync =  $rrLast['sync_last_time'];

		$deletedProduct = $bdd->prepare("SELECT item_id FROM item WHERE deleted_at > ? ");
		$deletedProduct->execute(array(htmlspecialchars($last_sync)));

		$deletedproducts = $deletedProduct->fetchAll();

		foreach ($deletedproducts as $product) {
			
			$deleteurl = $apiurl."wp-json/myapi/v1/trash_product";

			$data = [
			    "id" => $product['item_id']
			];

			$payload = json_encode($data);

			$ch = curl_init($deleteurl);

			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
			curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
			curl_setopt($ch, CURLOPT_USERPWD, 'rainAdmin:wAqGR_$z]N&J4e=w');   
			curl_setopt($ch, CURLOPT_HTTPHEADER, [
			    "Content-Type: application/json"
			]);

			$response = curl_exec($ch);

			curl_close($ch);
		}

		

		echo count($deletedproducts)." - Inventory deleted successfully!  <br>";
	//Delete stock end

?>

<a href="javascript:history.back()"><button style="padding:7px 20px;margin: 20px;cursor: pointer;">Go back</button></a>







