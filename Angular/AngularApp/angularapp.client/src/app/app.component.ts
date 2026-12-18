import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpErrorResponse } from '@angular/common/http';
import { forkJoin } from 'rxjs';
import { ViajesService } from './viajes.service';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './app.component.html'
})
export class AppComponent implements OnInit {
  tabla = 'Destinos';
  destinos: any[] = [];
  turistas: any[] = [];
  reservas: any[] = [];
  datos: any = {};
  id = 0;
  mensaje = '';
  ocupado = false;
  hoy = new Date(Date.now() - 5 * 3600000).toISOString().slice(0, 10);

  constructor(private servicio: ViajesService) {}

  ngOnInit() {
    this.cargar();
  }

  cargar() {
    this.ocupado = true;
    forkJoin({
      destinos: this.servicio.listar('Destinos'),
      turistas: this.servicio.listar('Turistas'),
      reservas: this.servicio.listar('Reservas')
    }).subscribe({
      next: resultado => {
        this.destinos = resultado.destinos;
        this.turistas = resultado.turistas;
        this.reservas = resultado.reservas;
        this.ocupado = false;
      },
      error: error => this.mostrarError(error)
    });
  }

  cambiar(tabla: string) {
    this.tabla = tabla;
    this.datos = {};
    this.id = 0;
    this.mensaje = '';
  }

  editar(fila: any) {
    this.datos = { ...fila };
    this.id = fila.reservaId || fila.destinoId || fila.turistaId;
    this.mensaje = '';
  }

  guardar() {
    if (this.ocupado) return;
    this.ocupado = true;
    this.servicio.guardar(this.tabla, this.id, this.datos).subscribe({
      next: () => {
        this.cambiar(this.tabla);
        this.cargar();
      },
      error: error => this.mostrarError(error)
    });
  }

  eliminar(id: number) {
    if (!confirm('¿Eliminar este registro?')) return;
    this.ocupado = true;
    this.servicio.eliminar(this.tabla, id).subscribe({
      next: () => {
        this.cambiar(this.tabla);
        this.cargar();
      },
      error: error => this.mostrarError(error)
    });
  }

  mostrarError(error: HttpErrorResponse) {
    this.ocupado = false;
    this.mensaje = typeof error.error === 'string' ? error.error : 'Revise los datos y la conexión al servidor.';
  }

  destino(id: number) {
    return this.destinos.find(d => d.destinoId === id);
  }

  turista(id: number) {
    return this.turistas.find(t => t.turistaId === id);
  }

  get filas() {
    if (this.tabla === 'Destinos') return this.destinos;
    if (this.tabla === 'Turistas') return this.turistas;
    return this.reservas;
  }
}
