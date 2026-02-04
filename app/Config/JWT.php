<?php

namespace Config;

class JWT
{
    public static $key = '62af2da51643b78bc5b68e134ac5c735be27c16af2fbbe1a2bf2fbdd21a96631'; 
    public static $algorithm = 'HS256';
    public static $issuer = 'MembersPortal';     
    public static $audience = 'root'; 
    public static $expiry = 3600;           
}
