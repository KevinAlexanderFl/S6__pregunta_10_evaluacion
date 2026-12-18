using System.ComponentModel.DataAnnotations;
using System.ComponentModel.DataAnnotations.Schema;

namespace AngularApp.Server.Model;

public class DestinosModel
{
    [Key, Column("destino_id")]
    public int DestinoId { get; set; }

    [Required, MaxLength(120), Column("nombre")]
    public string Nombre { get; set; } = "";

    [Required, MaxLength(120), Column("pais")]
    public string Pais { get; set; } = "";

    [Required, Column("descripcion")]
    public string Descripcion { get; set; } = "";

    [Range(0, 999999999.99), Column("costo", TypeName = "decimal(11,2)")]
    public decimal Costo { get; set; }
}
