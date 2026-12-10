<?php
class Agenda {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function buscarTarefasDoDia($usuarioId) {
        $stmt = $this->conn->prepare("
            SELECT a.*
            FROM agenda a
            WHERE a.id_usuario = ?
              AND a.data_agenda = CURDATE()
              AND COALESCE(a.concluido, 0) = 0
            ORDER BY a.horario IS NULL, a.horario ASC, a.id ASC
        ");
        $stmt->execute([$usuarioId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarTarefasPorData($usuarioId, $data) {
        $stmt = $this->conn->prepare("
            SELECT a.*
            FROM agenda a
            WHERE a.id_usuario = ?
              AND a.data_agenda = ?
              AND COALESCE(a.concluido, 0) = 0
            ORDER BY a.horario IS NULL, a.horario ASC, a.id ASC
        ");
        $stmt->execute([$usuarioId, $data]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarTarefaPorId($id, $usuarioId) {
        $stmt = $this->conn->prepare("
            SELECT * FROM agenda WHERE id = ? AND id_usuario = ? LIMIT 1
        ");
        $stmt->execute([$id, $usuarioId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function atualizarTarefa($id, $usuarioId, $titulo, $tipoAgenda, $dataAgenda, $descricao, $horario, $local) {
        $stmt = $this->conn->prepare("
            UPDATE agenda
            SET titulo = ?, tipo_agenda = ?, data_agenda = ?, descricao = ?, horario = ?, local = ?
            WHERE id = ? AND id_usuario = ? AND COALESCE(concluido, 0) = 0
        ");
        $stmt->execute([$titulo, $tipoAgenda, $dataAgenda, $descricao, $horario, $local, $id, $usuarioId]);
        if ($stmt->rowCount() > 0) {
            return true;
        }
        // Uma atualização sem mudança nos dados também é válida se a tarefa ainda está aberta.
        $check = $this->conn->prepare("SELECT 1 FROM agenda WHERE id = ? AND id_usuario = ? AND COALESCE(concluido, 0) = 0 LIMIT 1");
        $check->execute([$id, $usuarioId]);
        return (bool) $check->fetchColumn();
    }

    public function concluirTarefa($id, $usuarioId) {
        $stmt = $this->conn->prepare("
            UPDATE agenda
            SET concluido = 1, data_conclusao = CURDATE()
            WHERE id = ? AND id_usuario = ? AND COALESCE(concluido, 0) = 0
        ");
        $stmt->execute([$id, $usuarioId]);
        return $stmt->rowCount() > 0;
    }

    public function criarTarefa($usuarioId, $titulo, $tipoAgenda, $dataAgenda, $descricao, $horario, $local) {
        $stmt = $this->conn->prepare("
            INSERT INTO agenda (id_usuario, titulo, tipo_agenda, data_agenda, descricao, horario, local, concluido)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)
        ");
        return $stmt->execute([$usuarioId, $titulo, $tipoAgenda, $dataAgenda, $descricao, $horario, $local]);
    }
}
