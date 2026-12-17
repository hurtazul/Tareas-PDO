<?php

    class AlmacenPdo implements Almacen {

        private PDO $pdo;

        public function __construct(string $host, string $baseDatos, string $usuario, string $clave){
            
            $dsn = "mysql:host=$host;dbname=$baseDatos;charset=utf8mb4";
            $this->pdo = new PDO ($dsn, $usuario, $clave,[
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
        
        #[Override]
        public function cargar(): array {

            $consulta = $this->pdo->query("SELECT * FROM tareas ORDER BY id");

            $tareas = [];
            foreach ($consulta->fetchAll() as $fila) {
                $id = (int) $fila['id'];
                $texto = $fila['texto'];
                $hecha = (bool) $fila['hecha'];

                if ($fila['tipo'] === 'urgente') {
                    $tareas[] = new TareaUrgente($id, $texto, $hecha);
                } elseif ($fila['tipo'] === 'fecha') {
                    $tareas[] = new TareaConFecha($id, $texto, $fila['fechaLimite'] ,$hecha);
                } else {
                    $tareas[] = new Tarea($id, $texto, $hecha);
                }
            }
            return $tareas;
        }

        public function guardar(array $tareas): void {

            $this->pdo->beginTransaction();
            try {
                $this->pdo->exec('DELETE FROM tareas');

                $consulta = $this->pdo->prepare("INSERT INTO tareas (id, texto, hecha, tipo, fechaLimite)
                            VALUES (:id, :texto, :hecha, :tipo, :fechaLimite)");
                
                foreach ($tareas as $tarea) {
                    $datos = $tarea->toArray();
                    $consulta->execute([
                        'id' => $datos['id'],
                        'texto' => $datos['texto'],
                        'hecha' => $datos['hecha'] ? 1 : 0,
                        'tipo' => $datos['tipo'],
                        'fechaLimite' => $datos['fechaLimite'] ?? null,
                    ]);
                }
                $this->pdo->commit();
            } catch (PDOException $e) {
                $this->pdo->rollBack();
                throw $e;
            }
        } 

        }
?>