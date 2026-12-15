<?php
session_start();

include('../../postfolder/connexion.php');

logActivity($bdd,$_SESSION['ID'], 'Logout', 'User', 'Logout');

session_unset();
header('location:../../');