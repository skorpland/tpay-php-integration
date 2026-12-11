<?php
 //set ipn secret here
 $ipn_secret="";
 $test_mode =0;


  $response=array();
  $response=$_POST;
  	




  $txnid = $POST['order_id'];
  $tpay_signature =  $POST['tpay_signature'];
  $amount =  $POST['amt'];
  $status =  $POST['status'];
  $currency =  $POST['curr'];
  $received= $POST['received']; //string AMTCURR e.g 0.00102389BTC 

  $gateway_reference =  $POST['tpay_payment_id'];
 
  
 
  if(!isset($ipn_secret) or !isset($txnid) or !isset($tpay_signature)    or !isset($currency)   or !isset($received)  or !isset($gateway_reference)){

	die("Not a valid response or ipn_secret not set");	
		
	}

	$local_signature = md5($txnid.$currency.$amount.$received.$ipn_secret. $status);  


 if($local_signature == $tpay_signature)
	{
		//transaction successful 
		
		 
 
 //do the needful here
 
  
 

	} else {
		
	//transaction failed
	
		
		
	}


   ?>