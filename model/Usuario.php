<?php

class Usuario
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }
    //função para buscar usuario po email
    public function buscarPorEmail($email)
    {

        $stmt = $this->conn->prepare("SELECT id, nome, email, senha, ativo FROM usuario WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    //guarda o horário do ultimo login do usuario
    public function atualizaUltimoLogin($id)
    {
        $stmt = $this->conn->prepare("UPDATE usuario SET ultimo_login = NOW() WHERE id = ?");
        return  $stmt->execute([$id]);
    }

    //verifica se o email está cadastrado no banco
    public function emailExiste($email)
    {
        $stmt = $this->conn->prepare("SELECT id FROM usuario WHERE email = ?");

        $stmt->execute([$email]);

        return $stmt->fetch() !== false;
    }

    // Registra o usuário 
    public function registraUsu($nome, $email, $cpf, $telefone, $senha)
    {
        $stmt = $this->conn->prepare("INSERT INTO usuario(nome, email, cpf, telefone, senha) VALUES (?, ?, ?, ?, ?)");

        if (!$stmt->execute([$nome, $email, $cpf, $telefone, $senha])) {
            return false;
        }

        return $this->conn->lastInsertId();
    }

    public function cpfExiste($cpf)
    {
        $stmt = $this->conn->prepare("SELECT id FROM usuario WHERE cpf = ?");
        $stmt->execute([$cpf]);
        return $stmt->fetch() !== false;
    }

    public function buscarEmailAtivo($email)
    {
        $stmt = $this->conn->prepare("SELECT id, nome FROM usuario WHERE email = ? AND ativo = TRUE");
       $stmt->execute([$email]);
       return $stmt->fetch();
    }

    public function atualizarSenha($id, $senha){
        $stmt = $this->conn->prepare("UPDATE usuario SET senha = ? WHERE id = ?");
        return $stmt->execute([ $senha, $id]);
    }
}
