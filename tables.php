                <table>
                    <thead>
                        <tr>
                            <th>Seleccionar</th>
                            <th>Nivel</th>
                            <th>Maestro</th>
                            <th>Días</th>
                            <th>Horario</th>
                            <th>Salón</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($horarios_disponibles as $horario): ?>
                        <tr>
                            <td>
                                <input type="radio" name="horario_id" 
                                       value="<?php echo $horario['id']; ?>" 
                                       required
                                       <?php echo $horario === reset($horarios_disponibles) ? 'checked' : ''; ?>>
                            </td>
                            <td>Inglés <?php echo htmlspecialchars($horario['nivel']); ?></td>
                            <td><?php echo htmlspecialchars($horario['maestro']); ?></td>
                            <td><?php echo htmlspecialchars($horario['dias']); ?></td>
                            <td><?php echo htmlspecialchars($horario['hora_inicio'] . ' - ' . $horario['hora_fin']); ?></td>
                            <td><?php echo htmlspecialchars($horario['salon']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>






                <table>
                    <thead>
                        <tr>
                            <th>Seleccionar</th>
                            <th>Taller</th>
                            <th>Instructor</th>
                            <th>Días</th>
                            <th>Horario</th>
                            <th>Lugar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($talleres_disponibles as $taller): ?>
                        <tr>
                            <td>
                                <input type="radio" name="horario_id" 
                                       value="<?php echo $taller['id']; ?>" 
                                       required
                                       <?php echo $taller === reset($talleres_disponibles) ? 'checked' : ''; ?>>
                            </td>
                            <td><?php echo htmlspecialchars($taller['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($taller['maestro']); ?></td>
                            <td><?php echo htmlspecialchars($taller['dias']); ?></td>
                            <td><?php echo htmlspecialchars($taller['hora_inicio'] . ' - ' . $taller['hora_fin']); ?></td>
                            <td><?php echo htmlspecialchars($taller['salon']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>





                <table>
                    <thead>
                        <tr>
                            <th>Seleccionar</th>
                            <th>Deporte</th>
                            <th>Instructor</th>
                            <th>Días</th>
                            <th>Horario</th>
                            <th>Lugar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($deportes_disponibles as $deporte): ?>
                        <tr>
                            <td>
                                <input type="radio" name="horario_id" 
                                       value="<?php echo $deporte['id']; ?>" 
                                       required
                                       <?php echo $deporte === reset($deportes_disponibles) ? 'checked' : ''; ?>>
                            </td>
                            <td><?php echo htmlspecialchars($deporte['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($deporte['maestro']); ?></td>
                            <td><?php echo htmlspecialchars($deporte['dias']); ?></td>
                            <td><?php echo htmlspecialchars($deporte['hora_inicio'] . ' - ' . $deporte['hora_fin']); ?></td>
                            <td><?php echo htmlspecialchars($deporte['salon']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>