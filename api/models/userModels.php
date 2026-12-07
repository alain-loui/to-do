<?php
class UserSignUpModel{
    public string $name;
    public string $email;
    public string $password;
}

class UserUpdateModel{
    public int $id;
    public string $name;
    public string $email;
}

class UserLoginModel{
    public string $email;
    public string $password;
}

class UserLoginResModel{
    public int $id;
    public string $name;
    public string $email;
    public string $passwordHash;
}

class UserModel{
    public int $id;
    public string $name;
    public string $email;
}

class UserTokenModel{
    public int $id;
    public int $userId;
    public string $expirationDate;
}
?>