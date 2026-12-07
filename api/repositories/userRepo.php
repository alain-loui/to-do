<?php
include_once("../models/userModels.php");

class UserRepository{
    private $connection;
    public function __construct(PDO $connectionObj){
        $this->connection = $connectionObj;
    }

    public function create(UserSignUpModel $userData): bool|string{
        try{
            $query = $this->connection->prepare("INSERT INTO users(name, email, passwordHash) values(:name,:email,:passwordHash)");
            return $query->execute((array)$userData);
        }
        catch(Exception $e){
            return $e->getMessage();
        }
    }

    public function update(UserUpdateModel $userData): bool{
        try{
            $query = $this->connection->prepare("UPDATE users SET name=:name, email=:email WHERE id=:id");
            return $query->execute((array)$userData);
        }
        catch(Exception $e){
            return $e->getMessage();
        }
    }

    public function delete($id): bool|string{
        try{
            $query = $this->connection->prepare("DELETE FROM users WHERE id=:id");
            return $query->execute((array)$id);
        }
        catch(Exception $e){
            return $e->getMessage();
        }
    }

    public function findById($id): UserModel|null|string{
        try{
            $query = $this->connection->prepare("SELECT id, name, email FROM users WHERE id=:id");
            $result =  $query->execute((array)$id);
            $userResult = $result->setFetchMode(PDO::FETCH_CLASS, UserModel::class);
            $user = $userResult->fetch();
            return $user;
        }
        catch(Exception $e){
            return $e->getMessage();
        }
    }

    public function findByEmail($email): UserLoginResModel|null|string{
        try{
            $stmt = $this->connection->prepare("SELECT id, name, email, passwordHash FROM users WHERE email=:email");
            $stmt ->execute((array)$email);
            $stmt->setFetchMode(PDO::FETCH_CLASS, UserLoginResModel::class);
            $user = $stmt->fetch();
            return $user;
        }
        catch(Exception $e){
            return $e->getMessage();
        }
    }
}