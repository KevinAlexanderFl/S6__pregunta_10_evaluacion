using System.ComponentModel.DataAnnotations;
using System.ComponentModel.DataAnnotations.Schema;

namespace AngularApp.Server.Model;

public class TuristasModel
{
    [Key, Column("turista_id")]
    public int TuristaId { get; set; }

    [Required, MaxLength(120), Column("nombre")]
    public string Nombre { get; set; } = "";

    [Required, MaxLength(120), Column("apell_ido")]
    public string Apellido { get; set; } = "";

    [Required, EmailAddress, MaxLength(254), Column("email")]
    public string Email { get; set; } = "";

    [Required, MaxLength(30), Column("telefono")]
    public string Telefono { get; set; } = "";
}
