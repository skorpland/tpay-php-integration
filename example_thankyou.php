<?php
 //set ipn secret here
  $ipn_secret="";
  $test_mode =0;



  $txnid = $_GET['order_id'];
  $tpay_signature =  $_GET['tpay_signature'];
  $amount =  $_GET['amt'];
  $status =  $_GET['status'];
  $currency =  $_GET['curr'];
  $received= $_GET['received']; //string AMTCURR e.g 0.00102389BTC 
  $gateway_reference =  $_GET['tpay_payment_id'];
 
  

if(!isset($ipn_secret) or !isset($txnid) or !isset($tpay_signature)    or !isset($currency)   or !isset($received)  or !isset($gateway_reference)){

die("Not a valid response or ipn_secret not set");	
	
}

//local verification string		  
$local_signature = md5($txnid.$currency.$amount.$received.$ipn_secret.$status);  
 /* For additional security you may put $original_currency and $original_amount value from local db since $txnid is already available to fetch all info related to this transaction from local database */
  
  if($local_signature == $tpay_signature)
	{
		// Successful transaction
		//do the changes you do in any successful transaction
		 
		 
		 
		 
	 } else {
		 
	die("Transaction Failed or incorrecr tpay_signature sent");	 
	 }
     
 
   ?>