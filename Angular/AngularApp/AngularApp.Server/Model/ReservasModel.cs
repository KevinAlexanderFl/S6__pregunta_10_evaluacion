using System.ComponentModel.DataAnnotations;
using System.ComponentModel.DataAnnotations.Schema;

namespace AngularApp.Server.Model;

public class ReservasModel
{
    [Key, Column("reserva_id")]
    public int ReservaId { get; set; }

    [Range(1, int.MaxValue), Column("destino_id")]
    public int DestinoId { get; set; }

    [Range(1, int.MaxValue), Column("turista_id")]
    public int TuristaId { get; set; }

    [Required, Column("fecha_viaje")]
    public DateOnly FechaViaje { get; set; }
}
