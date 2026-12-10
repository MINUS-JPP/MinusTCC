<?php
class TokenRecuperacao{
    private $conn;

    public function __construct($conn){
        $this->conn = $conn;
    }
    public function criarToken($usuario_id, $token, $data_expiracao){
       $stmt = $this->conn->prepare("INSERT INTO tokens_recuperacao(usuario_id, token, data_expiracao) VALUES (?, ?, ?)");
       return $stmt->execute([$usuario_id, $token, $data_expiracao]);
      
}
    public function buscarTokenValido($token){
        $stmt = $this->conn->prepare("SELECT id, usuario_id, token, data_expiracao, usado FROM tokens_recuperacao WHERE token =? AND usado = FALSE AND data_expiracao > NOW()");
        $stmt->execute([$token]);   
        return $stmt->fetch();
    }

    public function marcarComoUsado($id){
        $stmt = $this->conn->prepare(" UPDATE tokens_recuperacao SET usado = TRUE WHERE id = ?");
        return $stmt->execute([$id]);
    }


}


?>