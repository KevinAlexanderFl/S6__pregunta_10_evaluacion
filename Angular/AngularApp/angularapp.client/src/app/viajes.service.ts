import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';

@Injectable({ providedIn: 'root' })
export class ViajesService {
  constructor(private http: HttpClient) {}

  listar(tabla: string) {
    return this.http.get<any[]>('/api/' + tabla);
  }

  guardar(tabla: string, id: number, datos: object) {
    const url = '/api/' + tabla;
    if (id) return this.http.put(url + '/' + id, datos);
    return this.http.post(url, datos);
  }

  eliminar(tabla: string, id: number) {
    return this.http.delete('/api/' + tabla + '/' + id);
  }
}
