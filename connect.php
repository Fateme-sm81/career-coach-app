<?php
$server="localhost";
$user="root";
$pass="";
$db="career_coach";
$conn=mysqli_connect($server,$user,$pass,$db, 3307);
if(!$conn)
{
    echo mysqli_connect_error();
}

?>